<?php

namespace App\Actions;

use App\Enums\AlertTypeEnum;
use App\Enums\AssetCategoryEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\LocationResultEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\Alert;
use App\Models\Indicator;
use App\Models\MaterialIssueLine;
use App\Models\OdometerReading;
use App\Models\Pause;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLocationEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Indicadores mensuales (flujo 10). Cada ejecución recalcula el mes completo. */
class CalculateIndicators
{
    public function __construct(private Notifier $notifier) {}

    public function handle(CarbonImmutable $month, bool $notify = true): void
    {
        $period = $month->startOfMonth();
        $range = [$period, $period->endOfMonth()];
        $orders = ServiceOrder::with('serviceRequest.vehicle')->where('status', ServiceOrderStatusEnum::Closed)->whereBetween('finished_at', $range)->get();
        $byWorkshop = fn (ServiceOrder $order): string => "{$order->workshop_id}-{$order->company_id}";
        $place = fn (ServiceOrder $order): array => ['workshop_id' => $order->workshop_id, 'company_id' => $order->company_id];

        $category = fn (ServiceOrder $order): ?string => $order->serviceRequest->vehicle->category?->value;
        $pauses = Pause::with('serviceOrder.serviceRequest.vehicle')->whereBetween('started_at', $range)->get();
        $outside = ServiceOrderLocationEvent::with('serviceOrder.serviceRequest.vehicle')->where('result', LocationResultEnum::Outside)
            ->whereBetween('device_date', $range)->get()->unique('service_order_id');

        // Los agregados por taller y empresa se calculan sobre todo o sobre una categoría.
        $grouped = fn (Collection $orders, Collection $pauses, Collection $outside): array => [
            'ESTIMATED_VS_ACTUAL_TIME' => $orders->where('estimated_minutes', '>', 0)->groupBy($byWorkshop)->map(fn (Collection $group): array => [
                ...$place($group->first()), 'value' => $group->sum('net_minutes') / $group->sum('estimated_minutes') * 100,
            ]),
            'NET_TIME_BY_JOB_TYPE' => $orders->groupBy($byWorkshop)->map(fn (Collection $group): array => [
                ...$place($group->first()), 'value' => $group->avg('net_minutes'),
            ]),
            'PAUSES_BY_REASON' => $pauses->groupBy(fn (Pause $pause): string => $byWorkshop($pause->serviceOrder))->map(fn (Collection $group): array => [
                ...$place($group->first()->serviceOrder), 'value' => $group->count(),
            ]),
            'SERVICES_OUTSIDE_AREA' => $outside->groupBy(fn ($event): string => $byWorkshop($event->serviceOrder))->map(fn (Collection $group): array => [
                ...$place($group->first()->serviceOrder), 'value' => $group->count(),
            ]),
        ];

        $values = array_map(fn (Collection $rows): array => $rows->values()->all(), $grouped($orders, $pauses, $outside) + [
            'COST_PER_VEHICLE' => $orders->groupBy('serviceRequest.vehicle_id')->map(fn (Collection $group, int $vehicleId): array => [
                'vehicle_id' => $vehicleId, 'company_id' => $group->first()->company_id, 'value' => $group->sum('total_cost'),
            ]),
            'COST_PER_KM' => $this->costPerKm($orders, $range),
            'REPEATED_PART_FAILURES' => $this->repeatedParts($period),
        ]);

        foreach (AssetCategoryEnum::cases() as $case) {
            $subset = $grouped(
                $orders->filter(fn (ServiceOrder $order): bool => $category($order) === $case->value),
                $pauses->filter(fn (Pause $pause): bool => $category($pause->serviceOrder) === $case->value),
                $outside->filter(fn ($event): bool => $category($event->serviceOrder) === $case->value),
            );

            foreach ($subset as $code => $rows) {
                array_push($values[$code], ...$rows->map(fn (array $row): array => [...$row, 'vehicle_category' => $case])->values()->all());
            }
        }

        DB::transaction(function () use ($values, $period, $notify): void {
            foreach (Indicator::all() as $indicator) {
                $indicator->indicatorValues()->whereDate('period', $period)->delete();

                foreach ($values[$indicator->code] ?? [] as $row) {
                    $value = $indicator->indicatorValues()->create([...$row, 'period' => $period, 'value' => round((float) $row['value'], 2)]);

                    if ($notify && ! isset($row['vehicle_category']) && $indicator->threshold !== null && $value->value > $indicator->threshold) {
                        $this->alert($indicator, $value, $period);
                    }
                }
            }
        });
    }

    /** Una sola alerta por indicador, mes y lugar o vehículo, aunque se recalcule a diario. */
    private function alert(Indicator $indicator, $value, CarbonImmutable $period): void
    {
        $subject = $value->vehicle?->plate ?? collect([$value->workshop?->name, $value->company?->name])->filter()->implode(' · ');
        $message = __(':indicator of :subject is :value (:month).', [
            'indicator' => __($indicator->name), 'subject' => $subject, 'value' => "{$value->value} {$indicator->unit}", 'month' => $period->format('m/Y'),
        ]);
        // El valor cambia cada día: se compara sin él.
        $prefix = str($message)->before((string) $value->value)->value();
        $exists = Alert::where(['entity' => 'indicators', 'entity_id' => $indicator->id])
            ->where('message', 'like', "{$prefix}%({$period->format('m/Y')}).")->exists();

        if (! $exists) {
            $this->notifier->raise(AlertTypeEnum::IndicatorThreshold, $indicator, $message);
        }
    }

    private function costPerKm(Collection $orders, array $range): Collection
    {
        $distances = OdometerReading::where('status', OdometerReadingStatusEnum::Valid)->whereBetween('date', $range)
            ->get()->groupBy('vehicle_id')->map(fn (Collection $readings): int => $readings->max('km') - $readings->min('km'));

        return $orders->groupBy('serviceRequest.vehicle_id')
            ->filter(fn (Collection $group, int $vehicleId): bool => ($distances[$vehicleId] ?? 0) > 0)
            ->map(fn (Collection $group, int $vehicleId): array => [
                'vehicle_id' => $vehicleId, 'company_id' => $group->first()->company_id, 'value' => $group->sum('total_cost') / $distances[$vehicleId],
            ]);
    }

    /** Piezas instaladas este mes que ya se habían instalado en el mismo camión en los 90 días anteriores. */
    private function repeatedParts(CarbonImmutable $period): Collection
    {
        $lines = MaterialIssueLine::with(['materialIssue.serviceOrder.serviceRequest', 'batch.purchaseOrderLine.item', 'materialReturnLines'])
            ->whereHas('materialIssue', fn ($query) => $query->whereBetween('date', [$period->subDays(90), $period->endOfMonth()]))->get()
            // Lo devuelto por completo no quedó instalado.
            ->filter(fn (MaterialIssueLine $line): bool => $line->batch->purchaseOrderLine->item->type === ItemTypeEnum::Part
                && (float) $line->materialReturnLines->sum('quantity') < (float) $line->quantity);

        return $lines->groupBy(fn (MaterialIssueLine $line): int => $line->materialIssue->serviceOrder->serviceRequest->vehicle_id)
            ->map(function (Collection $group, int $vehicleId) use ($period): array {
                $repeated = $group->groupBy(fn (MaterialIssueLine $line): int => $line->batch->purchaseOrderLine->item->id)
                    ->filter(fn (Collection $installs): bool => $installs->pluck('materialIssue.service_order_id')->unique()->count() > 1
                        && $installs->contains(fn (MaterialIssueLine $line): bool => $line->materialIssue->date >= $period));

                return ['vehicle_id' => $vehicleId, 'value' => $repeated->count()];
            })
            ->filter(fn (array $row): bool => $row['value'] > 0);
    }
}
