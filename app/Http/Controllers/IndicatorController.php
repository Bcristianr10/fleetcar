<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\PermissionsEnum;
use App\Enums\PortalGroupEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\Indicator;
use App\Models\Pause;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLabor;
use App\Models\Stock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IndicatorController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->date('month', 'Y-m')?->toImmutable()->startOfMonth() ?? CarbonImmutable::today()->startOfMonth();
        $range = [$month, $month->endOfMonth()];

        // Últimos 6 meses: los conteos se suman; costos, tiempos y porcentajes se promedian.
        $periods = collect(range(5, 0))->map(fn (int $back): CarbonImmutable => $month->subMonths($back));
        $trends = Indicator::with(['indicatorValues' => fn ($query) => $query->whereDate('period', '>=', $periods->first())->whereDate('period', '<=', $month)])->get()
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

        $user = $request->user();

        return view('indicators.index', [
            // Cada bloque del tablero depende de lo que el rol puede ver.
            'decisions' => PortalGroupEnum::Decisions->sectionsFor($user),
            'openOrders' => $user->can(PermissionsEnum::ViewServiceOrders->value) ? [
                ...collect([ServiceOrderStatusEnum::Open, ServiceOrderStatusEnum::InProgress, ServiceOrderStatusEnum::Paused])->mapWithKeys(fn (ServiceOrderStatusEnum $status): array => [
                    $status->label() => ServiceOrder::where('status', $status)->count(),
                ]),
                ServiceOrderStatusEnum::Closed->label().' ('.$month->format('m/y').')' => ServiceOrder::where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', $range)->count(),
            ] : null,
            'expiring' => $user->can(PermissionsEnum::ViewInventory->value)
                ? Stock::with(['batch.purchaseOrderLine.item', 'workshop'])->where('available_quantity', '>', 0)
                    ->whereHas('batch', fn ($query) => $query->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays(30)))
                    ->get()->sortBy('batch.expires_on')->take(5)
                : null,
            'trends' => $trends,
            'month' => $month,
            'canManage' => $request->user()->can(PermissionsEnum::ManageIndicators->value),
            'indicators' => Indicator::with(['indicatorValues' => fn ($query) => $query->whereDate('period', $month)->with(['workshop', 'company', 'vehicle'])->orderByDesc('value')])->get(),
            'pauses' => Pause::whereBetween('started_at', $range)->get()->countBy(fn (Pause $pause): string => __($pause->reason))->sortDesc()->take(10),
            // El tiempo de la orden se reparte según la duración estimada de cada trabajo.
            'jobTimes' => ServiceOrderLabor::with(['jobType', 'serviceOrder.labors.jobType'])
                ->whereHas('serviceOrder', fn ($query) => $query->where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', $range))
                ->get()->groupBy('jobType.name')->map(fn ($labors): int => (int) round($labors->avg(function (ServiceOrderLabor $labor): float {
                    $order = $labor->serviceOrder;
                    $estimated = $order->labors->sum(fn (ServiceOrderLabor $other): int => (int) $other->jobType->estimated_duration_minutes);

                    return $estimated > 0
                        ? $order->net_minutes * (int) $labor->jobType->estimated_duration_minutes / $estimated
                        : $order->net_minutes / $order->labors->count();
                }))),
        ]);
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
