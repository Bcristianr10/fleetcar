<?php

namespace App\Actions;

use App\Enums\PermissionsEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\AssetLoan;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Collection;

/**
 * Indicadores del tablero para decidir y actuar: cada tarjeta lleva color según su estado
 * y cada lista muestra lo que hay que atender, con enlace a la pantalla donde se resuelve.
 */
class OperationsOverview
{
    /** Días sin cerrar a partir de los cuales una orden se considera detenida. */
    private const int STALLED_DAYS = 3;

    /** Ventana y mínimo de correctivos para señalar un equipo con fallas repetidas. */
    private const int REPEAT_DAYS = 90;

    private const int REPEAT_MIN = 3;

    private const int TOP = 5;

    /**
     * @param  array<string, int>|null  $fleet  equipos operativos, en taller e inoperativos (en ese orden)
     * @return array{cards: list<array<string, mixed>>, lists: list<array<string, mixed>>}
     */
    public function handle(User $user, ?string $category, ?array $fleet): array
    {
        $can = fn (PermissionsEnum $permission): bool => $user->can($permission->value);
        $vehicles = fn ($query) => $query->ofCategory($category);
        $open = [ServiceOrderStatusEnum::Open, ServiceOrderStatusEnum::InProgress, ServiceOrderStatusEnum::Paused];
        $today = today();
        $cards = [];
        $lists = [];

        if ($fleet !== null && array_sum($fleet) > 0) {
            $ready = (int) round(array_values($fleet)[0] / array_sum($fleet) * 100);
            $cards[] = $this->card(__('Fleet availability'), "{$ready}%", __(':ready of :total equipment ready to work.', ['ready' => array_values($fleet)[0], 'total' => array_sum($fleet)]), 'fa-truck-fast', $ready >= 90 ? 'success' : ($ready >= 75 ? 'warning' : 'danger'), route('vehicles.index'));
        }

        if ($can(PermissionsEnum::ViewMaintenanceCalendar)) {
            $plans = MaintenancePlan::with(['vehicle', 'jobType'])->whereNotNull('vehicle_id')->where('active', true)->whereHas('vehicle', $vehicles)->get();
            $overdue = $plans->filter(fn (MaintenancePlan $plan): bool => $plan->next_due_on?->lt($today) ?? false)->sortBy('next_due_on')->values();
            $soon = $plans->filter(fn (MaintenancePlan $plan): bool => $plan->next_due_on?->betweenIncluded($today, $today->copy()->addDays(7)) ?? false)->count();
            $upToDate = $plans->isEmpty() ? 100 : (int) round(($plans->count() - $overdue->count()) / $plans->count() * 100);

            $cards[] = $this->card(__('Maintenance up to date'), "{$upToDate}%", __(':overdue overdue, :soon due in 7 days.', ['overdue' => $overdue->count(), 'soon' => $soon]), 'fa-calendar-check', $overdue->isEmpty() ? 'success' : ($upToDate >= 90 ? 'warning' : 'danger'), route('maintenance.index'));
            $lists[] = $this->list(__('Overdue maintenance'), 'fa-triangle-exclamation', route('maintenance.index'), $overdue->take(self::TOP)->map(fn (MaintenancePlan $plan): array => [
                'title' => $plan->vehicle->plate.' · '.$plan->jobType->name,
                'detail' => __(':days days overdue', ['days' => (int) $plan->next_due_on->diffInDays($today)]),
                'url' => route('maintenance.index'),
            ]));
        }

        if ($can(PermissionsEnum::ViewServiceOrders)) {
            $stalled = ServiceOrder::with('serviceRequest.vehicle')->whereIn('status', $open)
                ->whereHas('serviceRequest', fn ($query) => $query->whereDate('date', '<=', $today->copy()->subDays(self::STALLED_DAYS))->whereHas('vehicle', $vehicles))
                ->get()->sortBy(fn (ServiceOrder $order) => $order->serviceRequest->date)->values();
            $openTotal = ServiceOrder::whereIn('status', $open)->whereHas('serviceRequest.vehicle', $vehicles)->count();

            $cards[] = $this->card(__('Stalled orders'), (string) $stalled->count(), __(':days or more days open, of :total open orders.', ['days' => self::STALLED_DAYS, 'total' => $openTotal]), 'fa-hourglass-half', $stalled->isEmpty() ? 'success' : ($stalled->count() <= 3 ? 'warning' : 'danger'), route('service-orders.index'));
            $lists[] = $this->list(__('Orders open the longest'), 'fa-hourglass-half', route('service-orders.index'), $stalled->take(self::TOP)->map(fn (ServiceOrder $order): array => [
                'title' => $order->serviceRequest->vehicle->plate.' · '.__('Order #:id', ['id' => $order->id]),
                'detail' => __(':days days · :status', ['days' => (int) $order->serviceRequest->date->diffInDays(now()), 'status' => $order->status->label()]),
                'url' => route('service-orders.show', $order),
            ]));

            $month = ServiceRequest::whereBetween('date', [now()->startOfMonth(), now()->endOfMonth()])->whereHas('vehicle', $vehicles)->get()->countBy(fn (ServiceRequest $request) => $request->type->value);
            $preventive = (int) $month->get(ServiceRequestTypeEnum::Preventive->value, 0);
            $total = $month->sum();
            $share = $total > 0 ? (int) round($preventive / $total * 100) : null;

            $cards[] = $this->card(__('Preventive work share'), $share === null ? '—' : "{$share}%", __(':preventive preventive and :corrective corrective this month.', ['preventive' => $preventive, 'corrective' => $total - $preventive]), 'fa-shield-halved', match (true) {
                $share === null => 'secondary',
                $share >= 60 => 'success',
                $share >= 40 => 'warning',
                default => 'danger',
            }, route('service-orders.index'));
        }

        if ($can(PermissionsEnum::ViewVehicles)) {
            $repeat = ServiceRequest::where('type', ServiceRequestTypeEnum::Corrective)->where('date', '>=', now()->subDays(self::REPEAT_DAYS))->whereHas('vehicle', $vehicles)
                ->selectRaw('vehicle_id, count(*) as total')->groupBy('vehicle_id')->havingRaw('count(*) >= ?', [self::REPEAT_MIN])->orderByDesc('total')->take(self::TOP)->get();
            $plates = Vehicle::whereIn('id', $repeat->pluck('vehicle_id'))->pluck('plate', 'id');
            $lists[] = $this->list(__('Equipment with repeated failures'), 'fa-rotate', route('analytics.index', ['tab' => 'equipment']), $repeat->map(fn (ServiceRequest $row): array => [
                'title' => $plates[$row->vehicle_id],
                'detail' => __(':count corrective jobs in :days days', ['count' => $row->total, 'days' => self::REPEAT_DAYS]),
                'url' => route('vehicles.history', $row->vehicle_id),
            ]));

            $warranty = Vehicle::whereBetween('warranty_until_date', [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->ofCategory($category)->count();
            $cards[] = $this->card(__('Warranties ending'), (string) $warranty, __('Equipment whose warranty ends in 30 days.'), 'fa-file-shield', $warranty === 0 ? 'success' : 'warning', route('vehicles.index'));
        }

        if ($can(PermissionsEnum::ViewAssetLoans)) {
            $loans = AssetLoan::whereNull('returned_on')->whereHas('vehicle', $vehicles);
            $late = (clone $loans)->whereDate('expected_return_on', '<', $today)->count();

            $cards[] = $this->card(__('Overdue loans'), (string) $late, __(':count equipment on loan.', ['count' => (clone $loans)->count()]), 'fa-people-carry-box', $late === 0 ? 'success' : 'danger', route('asset-loans.index'));
        }

        if ($can(PermissionsEnum::ViewFinanceReport)) {
            $cost = fn ($start, $end): float => (float) ServiceOrder::where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', [$start, $end])->whereHas('serviceRequest.vehicle', $vehicles)->sum('total_cost');
            $current = $cost(now()->startOfMonth(), now()->endOfMonth());
            $previous = $cost(now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth());
            $change = $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;

            $cards[] = $this->card(__('Maintenance cost this month'), SystemSetting::money($current, 0), $change === null ? __('No cost recorded last month.') : __(':change% compared with last month.', ['change' => ($change > 0 ? '+' : '').$change]), 'fa-coins', match (true) {
                $change === null => 'secondary',
                $change <= 0 => 'success',
                $change <= 20 => 'warning',
                default => 'danger',
            }, route('finance.index'));

            $top = ServiceOrder::where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', [now()->startOfMonth(), now()->endOfMonth()])->whereHas('serviceRequest.vehicle', $vehicles)
                ->with('serviceRequest.vehicle')->get()->groupBy(fn (ServiceOrder $order): int => $order->serviceRequest->vehicle_id)
                ->map(fn (Collection $orders): array => ['plate' => $orders->first()->serviceRequest->vehicle->plate, 'vehicle_id' => $orders->first()->serviceRequest->vehicle_id, 'total' => (float) $orders->sum('total_cost')])
                ->filter(fn (array $row): bool => $row['total'] > 0)->sortByDesc('total')->take(self::TOP);
            $lists[] = $this->list(__('Equipment with the highest cost this month'), 'fa-coins', route('finance.index'), $top->map(fn (array $row): array => [
                'title' => $row['plate'],
                'detail' => SystemSetting::money($row['total'], 0),
                'url' => route('vehicles.history', $row['vehicle_id']),
            ]));
        }

        return ['cards' => $cards, 'lists' => $lists];
    }

    /** @return array<string, mixed> */
    private function card(string $label, string $value, string $hint, string $icon, string $color, string $url): array
    {
        return compact('label', 'value', 'hint', 'icon', 'color', 'url');
    }

    /**
     * @param  Collection<int, array{title: string, detail: string, url: string}>  $rows
     * @return array<string, mixed>
     */
    private function list(string $title, string $icon, string $url, Collection $rows): array
    {
        return ['title' => $title, 'icon' => $icon, 'url' => $url, 'rows' => $rows->values()];
    }
}
