<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Models\OdometerReading;
use App\Models\PartAlert;
use App\Models\SystemSetting;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;

/** Lecturas de kilometraje y horómetro: se guardan siempre; lo raro solo deja un aviso. */
class OdometerActions
{
    private const int MAX_DAILY_HOURS = 24;

    public function __construct(private FieldControlActions $control, private Notifier $notifier) {}

    /**
     * Motivos por los que una lectura llama la atención (vacío si es normal).
     *
     * @return list<string>
     */
    public function unusualReasons(Vehicle $vehicle, ?int $km, ?float $hours, CarbonInterface $at): array
    {
        $lastDate = $vehicle->odometerReadings()->latest('date')->first()?->date;
        $days = $lastDate === null ? null : max(1, (int) ceil($lastDate->diffInDays($at, true)));
        $reasons = [];

        foreach ([['km', $km, (int) $vehicle->current_km, $this->maxDailyKm($vehicle), $vehicle->meter_type->unit() ?: 'km'], ['hours', $hours, (float) $vehicle->current_hours, self::MAX_DAILY_HOURS, 'h']] as [$meter, $value, $current, $maximum, $unit]) {
            if ($value === null) {
                continue;
            }

            if ($value < $current) {
                $reasons[] = __(':value :unit is lower than the current reading (:current).', ['value' => number_format($value, $meter === 'hours' ? 1 : 0), 'unit' => $unit, 'current' => number_format($current, $meter === 'hours' ? 1 : 0)]);
            } elseif ($days !== null && $maximum > 0 && $value - $current > $maximum * $days) {
                $reasons[] = __(':value :unit more in :days day(s); the limit is :limit :unit.', ['value' => number_format($value - $current, $meter === 'hours' ? 1 : 0), 'days' => $days, 'limit' => number_format($maximum * $days), 'unit' => $unit]);
            }
        }

        return $reasons;
    }

    /** Se llama dentro de la transacción de sincronización. */
    public function record(array $payload, int $userId, CarbonInterface $at, ?int $serviceRequestId = null): OdometerReading
    {
        $data = Validator::make($payload, [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'km' => ['nullable', 'required_without:hours', 'integer', 'min:0', 'max:4000000000'],
            'hours' => ['nullable', 'required_without:km', 'numeric', 'min:0', 'max:99999999'],
            'justification' => ['nullable', 'string', 'max:500'],
        ])->validate();
        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);
        $km = isset($data['km']) ? (int) $data['km'] : null;
        $hours = isset($data['hours']) ? round((float) $data['hours'], 1) : null;

        // Un equipo medido en horas guarda ese valor en el contador principal.
        if ($vehicle->meter_type === MeterTypeEnum::Hours && $km === null) {
            [$km, $hours] = [(int) round($hours), null];
        }

        $reasons = $this->unusualReasons($vehicle, $km, $hours, $at);
        $reading = $vehicle->odometerReadings()->create([
            'user_id' => $userId,
            'service_request_id' => $serviceRequestId,
            'km' => $km,
            'hours' => $hours,
            'photo_url' => isset($payload['image']) ? $this->control->storeImage("odometer/{$vehicle->id}", $payload['image']) : null,
            'disk' => config('filesystems.uploads_disk'),
            'status' => $reasons === [] ? OdometerReadingStatusEnum::Valid : OdometerReadingStatusEnum::Warning,
            'justification' => $data['justification'] ?? null,
            'date' => $at,
        ]);

        $this->accept($vehicle, $reading);

        if ($reasons !== []) {
            $this->notifier->raise(AlertTypeEnum::OdometerWarning, $reading, str(__(':plate: unusual reading saved. :reasons', ['plate' => $vehicle->plate, 'reasons' => implode(' ', $reasons)]))->limit(497)->value());
        }

        return $reading;
    }

    /**
     * Pasa la lectura al equipo (salvo que haya una posterior) y recalcula promedios y fechas.
     * Una lectura menor que la actual solo se toma, como cambio de medidor, si trae justificación.
     */
    private function accept(Vehicle $vehicle, OdometerReading $reading): void
    {
        $isLatest = ! $vehicle->odometerReadings()->where('date', '>', $reading->date)->exists();
        $isChange = filled($reading->justification);

        if ($isLatest && $reading->km !== null && ($reading->km >= $vehicle->current_km || $isChange)) {
            // Una lectura menor aceptada es un cambio de odómetro.
            if ($reading->km < $vehicle->current_km) {
                $this->moveAlertsToNewOdometer($vehicle, $reading->km);
            }

            $vehicle->update(['current_km' => $reading->km]);
        }

        if ($isLatest && $reading->hours !== null && ($reading->hours >= (float) $vehicle->current_hours || $isChange)) {
            $vehicle->update(['current_hours' => $reading->hours]);
        }

        $this->updateAverages($vehicle);
        $this->reschedulePartAlerts($vehicle);
        app(TriggerAlerts::class)->forVehicle($vehicle->refresh());
    }

    private function updateAverages(Vehicle $vehicle): void
    {
        $readings = $vehicle->odometerReadings()->where('date', '>=', now()->subYear())->orderBy('date')->get();
        $km = $this->average($readings, 'km', $this->maxDailyKm($vehicle));
        $hours = $this->average($readings, 'hours', self::MAX_DAILY_HOURS);

        $vehicle->update(array_filter(['average_daily_km' => $km, 'average_daily_hours' => $hours], fn (?float $value): bool => $value !== null));
    }

    /** Promedio por día entre lecturas; un descenso o un salto imposible es un cambio de medidor y no promedia. */
    private function average(Collection $readings, string $column, int $maximum): ?float
    {
        $total = $days = 0;

        foreach ($readings->filter(fn (OdometerReading $reading): bool => $reading->{$column} !== null)->values()->sliding(2) as $pair) {
            [$previous, $next] = $pair->values()->all();
            $distance = $next->{$column} - $previous->{$column};

            if ($distance < 0 || ($maximum > 0 && $distance > $maximum * $this->days($previous->date, $next->date))) {
                continue;
            }

            $total += $distance;
            $days += $previous->date->diffInDays($next->date, true);
        }

        return $days < 1 || $total == 0 ? null : round($total / $days, 2);
    }

    /** Conserva la vida útil que le quedaba a cada pieza, medida con el odómetro nuevo. */
    private function moveAlertsToNewOdometer(Vehicle $vehicle, int $newKm): void
    {
        PartAlert::where('vehicle_id', $vehicle->id)->whereNotNull('target_km')
            ->whereHas('alert', fn ($query) => $query->whereIn('status', [AlertStatusEnum::Scheduled, AlertStatusEnum::Triggered]))->get()
            ->each(fn (PartAlert $partAlert) => $partAlert->update([
                'base_km' => $newKm,
                'target_km' => $newKm + max(0, $partAlert->target_km - $vehicle->current_km),
            ]));
    }

    /** Recalcula la fecha de las alertas pendientes que dependen del kilometraje. */
    private function reschedulePartAlerts(Vehicle $vehicle): void
    {
        $daily = (float) $vehicle->average_daily_km;

        if ($daily <= 0) {
            return;
        }

        $partAlerts = PartAlert::with(['alert.alertType', 'materialIssueLine.batch.purchaseOrderLine.item'])
            ->where('vehicle_id', $vehicle->id)->whereNotNull('target_km')->where('base_km', '<=', $vehicle->current_km)
            ->whereHas('alert', fn ($query) => $query->where('status', AlertStatusEnum::Scheduled))->get();

        foreach ($partAlerts as $partAlert) {
            $item = $partAlert->materialIssueLine->batch->purchaseOrderLine->item;
            $dueOn = collect([
                today()->addDays((int) floor(max(0, $partAlert->target_km - $vehicle->current_km) / $daily)),
                $item->lifespan_days ? $partAlert->installed_on->copy()->addDays($item->lifespan_days) : null,
            ])->filter()->min();

            $partAlert->alert->update([
                'due_on' => $dueOn,
                'notify_on' => $dueOn->copy()->subDays($item->warning_days ?? $partAlert->alert->alertType->lead_days),
            ]);
        }
    }

    /** Un horómetro no puede sumar más de 24 horas por día. */
    private function maxDailyKm(Vehicle $vehicle): int
    {
        return $vehicle->meter_type === MeterTypeEnum::Hours ? self::MAX_DAILY_HOURS : (int) SystemSetting::find('max_daily_km')?->value;
    }

    private function days(CarbonInterface $from, CarbonInterface $to): int
    {
        return max(1, (int) ceil($from->diffInDays($to, true)));
    }
}
