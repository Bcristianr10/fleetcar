<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Models\ActivityLog;
use App\Models\OdometerReading;
use App\Models\OfflineOperation;
use App\Models\PartAlert;
use App\Models\SystemSetting;
use App\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Reglas de kilometraje (flujo 9). */
class OdometerActions
{
    public function __construct(private FieldControlActions $control, private Notifier $notifier) {}

    /** Sospechosa si baja el kilometraje o el salto supera el máximo diario. */
    public function validate(Vehicle $vehicle, int $km, CarbonInterface $at): OdometerReadingStatusEnum
    {
        $lastDate = $this->validReadings($vehicle)->latest('date')->first()?->date;
        $maximum = $this->maxDaily($vehicle);
        $isUnusual = $km < $vehicle->current_km
            || ($lastDate !== null && $maximum > 0 && $km - $vehicle->current_km > $maximum * $this->days($lastDate, $at));

        return $isUnusual ? OdometerReadingStatusEnum::Suspicious : OdometerReadingStatusEnum::Valid;
    }

    /** Por qué la lectura quedó retenida, para quien la decide. */
    public function holdReason(OdometerReading $reading): string
    {
        $difference = $reading->km - $reading->vehicle->current_km;
        $unit = $reading->vehicle->meter_type->unit();

        if ($difference < 0) {
            return __(':km :unit less than the current reading.', ['km' => number_format(-$difference), 'unit' => $unit]);
        }

        $lastDate = $this->validReadings($reading->vehicle)->where('date', '<=', $reading->date)->latest('date')->first()?->date;
        $maximum = $this->maxDaily($reading->vehicle);

        if ($lastDate === null || $maximum <= 0) {
            return __(':km :unit more than the current reading.', ['km' => number_format($difference), 'unit' => $unit]);
        }

        $days = $this->days($lastDate, $reading->date);

        return __(':km :unit more in :days day(s); the limit is :limit :unit.', ['km' => number_format($difference), 'days' => $days, 'limit' => number_format($maximum * $days), 'unit' => $unit]);
    }

    /** Se llama dentro de la transacción de sincronización. */
    public function record(array $payload, int $userId, CarbonInterface $at, ?int $serviceRequestId = null): OdometerReading
    {
        $data = Validator::make($payload, [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'km' => ['required', 'integer', 'min:0', 'max:4000000000'],
            'justification' => ['nullable', 'string', 'max:500'],
        ])->validate();
        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

        $reading = $vehicle->odometerReadings()->create([
            'user_id' => $userId,
            'service_request_id' => $serviceRequestId,
            'km' => $data['km'],
            'photo_url' => isset($payload['image']) ? $this->control->storeImage("odometer/{$vehicle->id}", $payload['image']) : null,
            'disk' => config('filesystems.uploads_disk'),
            'status' => $this->validate($vehicle, (int) $data['km'], $at),
            'justification' => $data['justification'] ?? null,
            'date' => $at,
        ]);

        if ($reading->status === OdometerReadingStatusEnum::Valid) {
            $this->accept($vehicle, $reading);
        } else {
            $this->notifier->raise(AlertTypeEnum::OdometerPending, $reading, __(':plate: :km km is waiting for approval.', ['plate' => $vehicle->plate, 'km' => $reading->km]));
        }

        return $reading;
    }

    /** Decisión del aprobador sobre una lectura sospechosa. */
    public function resolve(OdometerReading $reading, bool $approve, ?string $reason = null): void
    {
        DB::transaction(function () use ($reading, $approve, $reason): void {
            $reading = OdometerReading::query()->lockForUpdate()->findOrFail($reading->id);

            abort_unless($reading->status === OdometerReadingStatusEnum::Suspicious, 409);

            $reading->update(['status' => $approve ? OdometerReadingStatusEnum::Valid : OdometerReadingStatusEnum::Rejected, 'rejection_reason' => $reason]);

            if ($approve) {
                $this->accept(Vehicle::query()->lockForUpdate()->findOrFail($reading->vehicle_id), $reading);
            } else {
                $this->discardMileage($reading);
            }

            // Lecturas que antes quedaban como conflicto de sincronización.
            OfflineOperation::where('status', OfflineOperationStatusEnum::Conflict)->where('payload->reading_id', $reading->id)
                ->update(['status' => $approve ? OfflineOperationStatusEnum::Applied : OfflineOperationStatusEnum::Rejected]);

            ActivityLog::record($reading, $approve ? ActivityActionEnum::Approve : ActivityActionEnum::Reject);

            $this->notifier->raise(AlertTypeEnum::OdometerResolved, $reading, trim(__(':plate: your reading of :km km is now :status.', [
                'plate' => $reading->vehicle->plate, 'km' => $reading->km, 'status' => $reading->status->label(),
            ]).' '.$reason), $reading->user);
        });
    }

    /** El servicio y sus alertas de piezas no se quedan con un kilometraje rechazado. */
    private function discardMileage(OdometerReading $reading): void
    {
        if ($reading->service_request_id === null) {
            return;
        }

        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($reading->vehicle_id);
        $reading->serviceRequest->update(['mileage' => $vehicle->current_km]);

        PartAlert::whereHas('materialIssueLine.materialIssue.serviceOrder', fn ($query) => $query->where('service_request_id', $reading->service_request_id))->get()
            ->each(fn (PartAlert $partAlert) => $partAlert->update([
                'base_km' => $vehicle->current_km,
                'target_km' => $partAlert->target_km === null ? null : $vehicle->current_km + max(0, $partAlert->target_km - $partAlert->base_km),
            ]));

        $this->reschedulePartAlerts($vehicle);
    }

    /** Actualiza el kilometraje (salvo que haya una lectura válida posterior) y el promedio diario. */
    private function accept(Vehicle $vehicle, OdometerReading $reading): void
    {
        if (! $this->validReadings($vehicle)->where('date', '>', $reading->date)->exists()) {
            // Una lectura aprobada menor que la actual es un cambio de odómetro.
            if ($reading->km < $vehicle->current_km) {
                $this->moveAlertsToNewOdometer($vehicle, $reading->km);
            }

            $vehicle->update(['current_km' => $reading->km]);
        }

        $maximum = $this->maxDaily($vehicle);
        $totalKm = $totalDays = 0;
        $readings = $this->validReadings($vehicle)->where('date', '>=', now()->subYear())->orderBy('date')->get();

        foreach ($readings->sliding(2) as $pair) {
            [$previous, $next] = $pair->values()->all();
            $distance = $next->km - $previous->km;

            // Un descenso o un salto imposible es un cambio de odómetro: no promedia.
            if ($distance < 0 || ($maximum > 0 && $distance > $maximum * $this->days($previous->date, $next->date))) {
                continue;
            }

            $totalKm += $distance;
            $totalDays += $previous->date->diffInDays($next->date, true);
        }

        if ($totalDays < 1 || $totalKm === 0) {
            return;
        }

        $vehicle->update(['average_daily_km' => round($totalKm / $totalDays, 2)]);
        $this->reschedulePartAlerts($vehicle);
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

    private function validReadings(Vehicle $vehicle): HasMany
    {
        return $vehicle->odometerReadings()->where('status', OdometerReadingStatusEnum::Valid);
    }

    /** Un horómetro no puede sumar más de 24 horas por día. */
    private function maxDaily(Vehicle $vehicle): int
    {
        return $vehicle->meter_type === MeterTypeEnum::Hours ? 24 : (int) SystemSetting::find('max_daily_km')?->value;
    }

    private function days(CarbonInterface $from, CarbonInterface $to): int
    {
        return max(1, (int) ceil($from->diffInDays($to, true)));
    }
}
