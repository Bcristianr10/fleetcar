<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\JobType;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Historial migrado: la orden nace cerrada con su fecha real. No pide checklist, fotos ni firma,
 * no toca el inventario y no dispara avisos de cosas ya vencidas.
 */
class RegisterPastService
{
    public function __construct(private MaintenanceSchedule $maintenance, private Notifier $notifier, private CalculateIndicators $indicators) {}

    /** @param  array<string, mixed>  $data  ya validados */
    public function handle(array $data, User $recorder): ServiceOrder
    {
        $at = CarbonImmutable::parse("{$data['date']} 12:00", 'America/Bogota')->utc();

        $order = DB::transaction(function () use ($data, $recorder, $at): ServiceOrder {
            $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);
            $mechanic = User::findOrFail($data['mechanic_id']);
            $km = $vehicle->meter_type === MeterTypeEnum::None ? 0 : (int) $data['km'];
            $jobTypes = JobType::findMany($data['job_type_ids']);
            $minutes = $data['net_minutes'] ?? null;

            $request = $vehicle->serviceRequests()->create([
                'mechanic_id' => $mechanic->id,
                'type' => $data['type'],
                'mileage' => $km,
                'under_warranty' => $this->wasUnderWarranty($vehicle, $km, $at),
                'date' => $at,
                'is_retroactive' => true,
                'recorded_by_id' => $recorder->id,
            ]);
            $order = $request->serviceOrder()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $vehicle->company_id,
                'workshop_id' => $data['workshop_id'],
                'status' => ServiceOrderStatusEnum::Closed,
                'total_cost' => bcadd((string) $jobTypes->sum('flat_rate'), (string) ($data['other_cost'] ?? 0), 2),
                'estimated_minutes' => $jobTypes->sum('estimated_duration_minutes'),
                'net_minutes' => $minutes,
                'started_at' => $at->subMinutes((int) $minutes),
                'finished_at' => $at,
                'hourly_cost_applied' => $mechanic->hourly_cost,
                'internal_labor_cost' => $mechanic->hourly_cost === null || $minutes === null ? null : round($minutes / 60 * (float) $mechanic->hourly_cost, 2),
            ]);
            $order->labors()->createMany($jobTypes->map(fn (JobType $jobType): array => ['job_type_id' => $jobType->id, 'applied_rate' => $jobType->flat_rate])->all());

            if ($km > 0) {
                $this->recordReading($vehicle, $request->id, $km, $recorder, $at);
            }

            $this->completeMaintenance($order, $at);
            ActivityLog::record($order, ActivityActionEnum::Create);

            return $order;
        });

        $this->indicators->handle($at->setTimezone('America/Bogota'), notify: false);

        return $order;
    }

    private function wasUnderWarranty(Vehicle $vehicle, int $km, CarbonImmutable $at): bool
    {
        return ($vehicle->warranty_until_date !== null || $vehicle->warranty_until_km !== null)
            && ($vehicle->warranty_until_date === null || $at->toDateString() <= $vehicle->warranty_until_date->toDateString())
            && ($vehicle->warranty_until_km === null || $km <= $vehicle->warranty_until_km);
    }

    /**
     * La lectura entra al historial solo si encaja entre las vecinas, y solo mueve el medidor
     * actual si es la más reciente y no lo hace retroceder.
     */
    private function recordReading(Vehicle $vehicle, int $requestId, int $km, User $recorder, CarbonImmutable $at): void
    {
        $valid = fn () => $vehicle->odometerReadings()->where('status', OdometerReadingStatusEnum::Valid);
        $previous = $valid()->where('date', '<=', $at)->latest('date')->first();
        $next = $valid()->where('date', '>', $at)->oldest('date')->first();

        if (($previous && $km < $previous->km) || ($next ? $km > $next->km : false)) {
            return;
        }

        $vehicle->odometerReadings()->create([
            'user_id' => $recorder->id,
            'service_request_id' => $requestId,
            'km' => $km,
            'disk' => config('filesystems.uploads_disk'),
            'status' => OdometerReadingStatusEnum::Valid,
            'date' => $at,
        ]);

        if ($next === null && $km > $vehicle->current_km) {
            $vehicle->update(['current_km' => $km]);
        }
    }

    /** Si el plan queda vencido por la fecha antigua, se deja un aviso ya atendido para que no se dispare. */
    private function completeMaintenance(ServiceOrder $order, CarbonImmutable $at): void
    {
        $type = $this->notifier->type(AlertTypeEnum::MaintenanceDue);

        $this->maintenance->complete($order, $at)->each(function (MaintenancePlan $plan) use ($type): void {
            Alert::where(['entity' => $plan->getTable(), 'entity_id' => $plan->id, 'status' => AlertStatusEnum::Handled])
                ->whereNull('handled_by')->whereDate('created_on', '>', $plan->last_done_on)
                ->update(['status' => AlertStatusEnum::Cancelled]);

            if ($plan->next_due_on?->lt(today())) {
                Alert::create([
                    'alert_type_id' => $type->id,
                    'entity' => $plan->getTable(),
                    'entity_id' => $plan->id,
                    'message' => str(__(':plate needs ":job" on :date.', ['plate' => $plan->vehicle->plate, 'job' => $plan->jobType->name, 'date' => $plan->next_due_on->format('d/m/Y')]))->limit(497)->value(),
                    'due_on' => $plan->next_due_on,
                    'status' => AlertStatusEnum::Handled,
                    'handled_at' => now(),
                    'created_on' => now(),
                ]);
            }
        });
    }
}
