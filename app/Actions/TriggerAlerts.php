<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Models\Alert;
use App\Models\AssetLoan;
use App\Models\MaintenancePlan;
use App\Models\Vehicle;
use App\Models\SystemSetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Tarea diaria: programa los vencimientos y dispara las alertas que llegaron a su fecha. */
class TriggerAlerts
{
    public function __construct(private Notifier $notifier, private MaintenanceSchedule $maintenance) {}

    public function handle(): int
    {
        $this->scheduleExpirations();

        return $this->dispatchDue();
    }

    /** Evalúa los planes de un equipo tras una lectura nueva, sin esperar la tarea diaria. */
    public function forVehicle(Vehicle $vehicle): void
    {
        $this->scheduleMaintenance($vehicle);
        DB::afterCommit(fn (): int => $this->dispatchDue());
    }

    private function dispatchDue(): int
    {
        $due = Alert::with(['alertType', 'partAlert.vehicle', 'partAlert.materialIssueLine.batch.purchaseOrderLine.item'])
            ->where('status', AlertStatusEnum::Scheduled)->get()
            ->filter(fn (Alert $alert): bool => $alert->notify_on?->lte(today()) || $this->reachedMileage($alert));

        foreach ($due as $alert) {
            DB::transaction(function () use ($alert): void {
                // Solo quien la reclama primero la entrega: evita avisos dobles entre el comando y una sincronización.
                $claimed = Alert::whereKey($alert->id)->where('status', AlertStatusEnum::Scheduled)
                    ->update(['status' => AlertStatusEnum::Triggered, 'triggered_at' => now()]);

                $claimed && $this->notifier->deliver($alert->refresh());
            });
        }

        return $due->count();
    }

    /** Alertas de pieza por kilometraje: avisa cuando falta menos que el margen del ítem. */
    private function reachedMileage(Alert $alert): bool
    {
        $partAlert = $alert->partAlert;

        return $partAlert?->target_km !== null
            && $partAlert->target_km - $partAlert->vehicle->current_km <= (int) $partAlert->materialIssueLine->batch->purchaseOrderLine->item->warning_km;
    }

    private function scheduleExpirations(): void
    {
        $warranties = $this->notifier->type(AlertTypeEnum::WarrantyExpiration);


        $this->scheduleMileageWarranties($warranties);
        $this->scheduleLoans();
        $this->scheduleMaintenance();

        Vehicle::whereBetween('warranty_until_date', [today()->toDateString(), today()->addDays((int) $warranties->lead_days)->endOfDay()])->get()
            ->each(fn (Vehicle $vehicle) => $this->schedule($warranties, $vehicle, $vehicle->warranty_until_date, __('The warranty of :plate ends on :date.', [
                'plate' => $vehicle->plate, 'date' => $vehicle->warranty_until_date->format('d/m/Y'),
            ])));
    }

    /**
     * Un aviso temprano y otro de vencido por ciclo de cada plan, con la anticipación que tenga configurada.
     * La medida que primero llega al margen (horas, kilómetros o días) decide el mensaje.
     */
    private function scheduleMaintenance(?Vehicle $vehicle = null): void
    {
        $plans = MaintenancePlan::with(['vehicle', 'jobType'])->whereNotNull('vehicle_id')->where('active', true)
            ->when($vehicle, fn ($query) => $query->where('vehicle_id', $vehicle->id))->get();
        // Las fechas por uso cambian con las lecturas nuevas.
        $plans->each(fn (MaintenancePlan $plan) => $this->maintenance->refresh($plan));

        foreach ($plans as $plan) {
            $status = $this->maintenance->status($plan);

            if ($status['state'] === 'OK') {
                continue;
            }

            $type = $this->notifier->type($status['state'] === 'OVERDUE' ? AlertTypeEnum::MaintenanceOverdue : AlertTypeEnum::MaintenanceDue);
            $sent = $type->alerts()->where(['entity' => $plan->getTable(), 'entity_id' => $plan->id])
                ->where('status', '!=', AlertStatusEnum::Cancelled)->whereDate('created_on', '>', $plan->last_done_on ?? '1970-01-01')->exists();

            if (! $sent) {
                $this->schedule($type, $plan, $plan->next_due_on ?? today(), __($status['state'] === 'OVERDUE' ? ':plate is overdue for ":job": :detail.' : ':plate needs ":job" soon: :detail.', [
                    'plate' => $plan->vehicle->plate, 'job' => $plan->jobType->name, 'detail' => $this->maintenance->remainingText($status),
                ]));
            }
        }
    }


    /** Préstamos próximos a vencer y equipos que ya debieron reingresar. */
    private function scheduleLoans(): void
    {
        $dueSoon = $this->notifier->type(AlertTypeEnum::LoanDueSoon);
        $dueToday = $this->notifier->type(AlertTypeEnum::LoanDueToday);
        $overdue = $this->notifier->type(AlertTypeEnum::LoanOverdue);
        $open = fn () => AssetLoan::with('vehicle')->whereNull('returned_on');
        $message = fn (string $text, AssetLoan $loan): string => __($text, ['plate' => $loan->vehicle->plate, 'borrower' => $loan->borrower_name, 'date' => $loan->expected_return_on->format('d/m/Y')]);

        $open()->whereDate('expected_return_on', '>=', today())->whereDate('expected_return_on', '<=', today()->addDays((int) $dueSoon->lead_days))->get()
            ->each(fn (AssetLoan $loan) => $this->schedule($dueSoon, $loan, $loan->expected_return_on, $message(':plate lent to :borrower is due back on :date.', $loan)));

        $open()->whereDate('expected_return_on', today())->get()
            ->each(fn (AssetLoan $loan) => $this->schedule($dueToday, $loan, $loan->expected_return_on, __(':plate lent to :borrower is due back today.', ['plate' => $loan->vehicle->plate, 'borrower' => $loan->borrower_name])));

        $open()->whereDate('expected_return_on', '<', today())->get()
            ->each(fn (AssetLoan $loan) => $this->schedule($overdue, $loan, $loan->expected_return_on, $message(':plate lent to :borrower should have returned on :date.', $loan)));
    }

    /** Garantías a punto de agotarse por kilometraje. */
    private function scheduleMileageWarranties(Model $warranties): void
    {
        $margin = (int) (SystemSetting::find('warranty_warning_km')?->value ?? 1000);

        Vehicle::whereNotNull('warranty_until_km')
            ->whereColumn('current_km', '<=', 'warranty_until_km')
            ->whereRaw('warranty_until_km - current_km <= ?', [$margin])
            ->where(fn ($query) => $query->whereNull('warranty_until_date')->orWhereDate('warranty_until_date', '>=', today()))->get()
            ->each(fn (Vehicle $vehicle) => $this->schedule($warranties, $vehicle, null, __('The warranty of :plate ends at :reading.', [
                'plate' => $vehicle->plate, 'reading' => $vehicle->formatMeter($vehicle->warranty_until_km),
            ])));
    }

    private function schedule(Model $type, Model $entity, ?Carbon $dueOn, string $message): void
    {
        if ($type->active === false) {
            return;
        }

        $type->alerts()->firstOrCreate(
            ['entity' => $entity->getTable(), 'entity_id' => $entity->getKey(), 'due_on' => $dueOn],
            ['message' => str($message)->limit(497)->value(), 'notify_on' => today(), 'status' => AlertStatusEnum::Scheduled, 'created_on' => now()],
        );
    }
}
