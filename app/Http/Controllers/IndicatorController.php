<?php

namespace App\Http\Controllers;

use App\Actions\OperationsOverview;
use App\Enums\ActivityActionEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\PermissionsEnum;
use App\Enums\PortalGroupEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\Indicator;
use App\Models\OdometerReading;
use App\Models\Pause;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderExternalExpense;
use App\Models\ServiceOrderLabor;
use App\Models\ServiceRequest;
use App\Models\Stock;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(Request $request, OperationsOverview $operations): View
    {
        $month = $request->date('month', 'Y-m')?->toImmutable()->startOfMonth() ?? CarbonImmutable::today()->startOfMonth();
        $range = [$month, $month->endOfMonth()];
        $user = $request->user();
        $seesIndicators = $user->can(PermissionsEnum::ViewIndicators->value);
        $category = $request->query('category');
        $tab = $seesIndicators && $request->query('tab') === 'indicators' ? 'indicators' : 'overview';
        $fleet = $user->can(PermissionsEnum::ViewVehicles->value) ? $this->fleetStatus($category) : null;
        $ownOrders = fn () => ServiceOrder::whereHas('serviceRequest', fn ($query) => $query->visibleTo($user))
            ->tap(fn ($query) => $this->filterByCategory($query, 'serviceRequest.vehicle', $category));

        return view('indicators.index', [
            // Cada bloque del tablero depende de lo que el rol puede ver.
            'decisions' => PortalGroupEnum::Decisions->sectionsFor($user),
            'openOrders' => $user->can(PermissionsEnum::ViewServiceOrders->value) ? [
                ...collect([ServiceOrderStatusEnum::Open, ServiceOrderStatusEnum::InProgress, ServiceOrderStatusEnum::Paused])->mapWithKeys(fn (ServiceOrderStatusEnum $status): array => [
                    $status->label() => $ownOrders()->where('status', $status)->count(),
                ]),
                ServiceOrderStatusEnum::Closed->label().' ('.$month->format('m/y').')' => $ownOrders()->where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', $range)->count(),
            ] : null,
            'fleet' => $fleet,
            'operations' => $seesIndicators && $tab === 'overview' ? $operations->handle($user, $category, $fleet) : null,
            'expiring' => $user->can(PermissionsEnum::ViewInventory->value)
                ? Stock::with(['batch.purchaseOrderLine.item', 'workshop'])->where('available_quantity', '>', 0)
                    ->whereHas('batch', fn ($query) => $query->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays(30)))
                    ->get()->sortBy('batch.expires_on')->take(5)
                : null,
            'mine' => $seesIndicators ? null : $this->mechanicSummary($user, $month, $range, $category),
            'month' => $month,
            'tab' => $tab,
            'seesIndicators' => $seesIndicators,
            'canManage' => $user->can(PermissionsEnum::ManageIndicators->value),
            ...($seesIndicators && $tab === 'indicators' ? $this->indicatorData($month, $range, $category) : ['trends' => collect(), 'indicators' => collect(), 'pauses' => collect(), 'jobTimes' => collect()]),
        ]);
    }

    /**
     * Equipos por estado; una orden abierta manda sobre el estado registrado.
     *
     * @return array<string, int>
     */
    private function fleetStatus(?string $category): array
    {
        $inWorkshop = ServiceRequest::whereHas('serviceOrder', fn ($query) => $query->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided]))->select('vehicle_id');
        $idle = fn (OperationalStatusEnum $status): int => Vehicle::ofCategory($category)->whereNotIn('id', clone $inWorkshop)->where('operational_status', $status)->count();

        return [
            OperationalStatusEnum::Operative->label() => $idle(OperationalStatusEnum::Operative),
            __('In workshop') => Vehicle::ofCategory($category)->whereIn('id', clone $inWorkshop)->count(),
            OperationalStatusEnum::Inoperative->label() => $idle(OperationalStatusEnum::Inoperative),
        ];
    }

    /**
     * Resumen del mes del mecánico: solo sus propias órdenes, gastos y lecturas.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array{stats: array<string, int|string>, followUp: array<string, int>, trends: list<array{title: string, unit: string, labels: list<string>, data: list<float|int>}>}
     */
    private function mechanicSummary(User $user, CarbonImmutable $month, array $range, ?string $category): array
    {
        // Últimos 6 meses de órdenes cerradas propias.
        $periods = collect(range(5, 0))->map(fn (int $back): CarbonImmutable => $month->subMonths($back));
        $closedByMonth = ServiceOrder::whereHas('serviceRequest', fn ($query) => $query->visibleTo($user))
            ->tap(fn ($query) => $this->filterByCategory($query, 'serviceRequest.vehicle', $category))
            ->where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', [$periods->first(), $range[1]])->get()
            ->groupBy(fn (ServiceOrder $order): string => $order->finished_at->format('Y-m'));
        $closed = $closedByMonth->get($month->format('Y-m'), collect());
        $minutes = (int) $closed->sum('net_minutes');
        $expenses = fn (ExpenseStatusEnum $status): int => ServiceOrderExternalExpense::where(['registered_by_id' => $user->id, 'status' => $status])->count();
        $readings = fn (OdometerReadingStatusEnum $status): int => OdometerReading::where(['user_id' => $user->id, 'status' => $status])->count();
        $labels = $periods->map(fn (CarbonImmutable $period): string => $period->format('m/y'))->all();

        return [
            'stats' => [
                __('Closed orders').' ('.$month->format('m/y').')' => $closed->count(),
                __('Net time worked').' ('.$month->format('m/y').')' => intdiv($minutes, 60).':'.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).' h',
            ],
            'followUp' => [
                __('Expenses pending approval') => $expenses(ExpenseStatusEnum::Pending),
                __('Expenses rejected') => $expenses(ExpenseStatusEnum::Rejected),
                __('Mileage readings under review') => $readings(OdometerReadingStatusEnum::Suspicious),
                __('Mileage readings rejected') => $readings(OdometerReadingStatusEnum::Rejected),
            ],
            'trends' => [
                ['title' => __('Closed orders'), 'unit' => '', 'labels' => $labels, 'data' => $periods->map(fn (CarbonImmutable $period): int => $closedByMonth->get($period->format('Y-m'), collect())->count())->all()],
                ['title' => __('Net time worked'), 'unit' => 'h', 'labels' => $labels, 'data' => $periods->map(fn (CarbonImmutable $period): float => round($closedByMonth->get($period->format('Y-m'), collect())->sum('net_minutes') / 60, 1))->all()],
            ],
        ];
    }

    /**
     * Indicadores del mes, tendencias y detalles (solo para quien los consulta).
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $range
     * @return array<string, mixed>
     */
    private function indicatorData(CarbonImmutable $month, array $range, ?string $category): array
    {
        // Sin filtro se muestran las filas generales; con filtro, las de la categoría y sus vehículos.
        $segment = fn ($query) => $category
            ? $query->where(fn ($query) => $query->where('vehicle_category', $category)->orWhereHas('vehicle', fn ($query) => $query->ofCategory($category)))
            : $query->whereNull('vehicle_category');
        // Últimos 6 meses: los conteos se suman; costos, tiempos y porcentajes se promedian.
        $periods = collect(range(5, 0))->map(fn (int $back): CarbonImmutable => $month->subMonths($back));
        $trends = Indicator::with(['indicatorValues' => fn ($query) => $segment($query->whereDate('period', '>=', $periods->first())->whereDate('period', '<=', $month))])->get()
            ->mapWithKeys(function (Indicator $indicator) use ($periods): array {
                $isCount = in_array($indicator->code, ['PAUSES_BY_REASON', 'SERVICES_OUTSIDE_AREA', 'REPEATED_PART_FAILURES'], true);
                $byMonth = $indicator->indicatorValues->groupBy(fn ($value): string => Carbon::parse($value->period)->format('Y-m'));

                return [$indicator->id => [
                    'label' => $isCount ? __('Total') : __('Average'),
                    'months' => $periods->mapWithKeys(function (CarbonImmutable $period) use ($byMonth, $isCount): array {
                        $values = $byMonth->get($period->format('Y-m'));

                        return [$period->format('m/y') => $values ? round((float) ($isCount ? $values->sum('value') : $values->avg('value')), 2) : null];
                    }),
                ]];
            });

        return [
            'trends' => $trends,
            'indicators' => Indicator::with(['indicatorValues' => fn ($query) => $segment($query->whereDate('period', $month))->with(['workshop', 'company', 'vehicle'])->orderByDesc('value')])->get(),
            'pauses' => Pause::whereBetween('started_at', $range)->tap(fn ($query) => $this->filterByCategory($query, 'serviceOrder.serviceRequest.vehicle', $category))->get()->countBy(fn (Pause $pause): string => __($pause->reason))->sortDesc()->take(5),
            // El tiempo de la orden se reparte según la duración estimada de cada trabajo.
            'jobTimes' => ServiceOrderLabor::with(['jobType', 'serviceOrder.labors.jobType'])
                ->whereHas('serviceOrder', fn ($query) => $query->where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', $range))
                ->tap(fn ($query) => $this->filterByCategory($query, 'serviceOrder.serviceRequest.vehicle', $category))
                ->get()->groupBy('jobType.name')->map(fn ($labors): int => (int) round($labors->avg(function (ServiceOrderLabor $labor): float {
                    $order = $labor->serviceOrder;
                    $estimated = $order->labors->sum(fn (ServiceOrderLabor $other): int => (int) $other->jobType->estimated_duration_minutes);

                    return $estimated > 0
                        ? $order->net_minutes * (int) $labor->jobType->estimated_duration_minutes / $estimated
                        : $order->net_minutes / $order->labors->count();
                })))->sortDesc()->take(5),
        ];
    }

    private function filterByCategory(Builder $query, string $relation, ?string $category): void
    {
        if ($category) {
            $query->whereHas($relation, fn (Builder $query) => $query->ofCategory($category));
        }
    }

    public function update(Request $request, Indicator $indicator): RedirectResponse
    {
        $data = $request->validate(['threshold' => ['nullable', 'numeric', 'min:0', 'max:999999999999']], attributes: ['threshold' => __('Threshold')]);
        $old = $indicator->only('threshold');
        $indicator->update($data);

        ActivityLog::record($indicator, ActivityActionEnum::Update, $old, $indicator->only('threshold'));

        return to_route('indicators.index')->with('success', __('Saved successfully.'));
    }
}
