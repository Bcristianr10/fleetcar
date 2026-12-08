<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Tarea diaria: programa los vencimientos y dispara las alertas que llegaron a su fecha. */
class TriggerAlerts
{
    public function __construct(private Notifier $notifier) {}

    public function handle(): int
    {
        $this->scheduleExpirations();

        $due = Alert::with(['alertType', 'partAlert.vehicle', 'partAlert.materialIssueLine.batch.purchaseOrderLine.item'])
            ->where('status', AlertStatusEnum::Scheduled)->get()
            ->filter(fn (Alert $alert): bool => $alert->notify_on?->lte(today()) || $this->reachedMileage($alert));

        foreach ($due as $alert) {
            DB::transaction(function () use ($alert): void {
                $alert->update(['status' => AlertStatusEnum::Triggered, 'triggered_at' => now()]);
                $this->notifier->deliver($alert);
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
        $batches = $this->notifier->type(AlertTypeEnum::BatchExpiration);
        $warranties = $this->notifier->type(AlertTypeEnum::WarrantyExpiration);

        Batch::with('purchaseOrderLine.item')->whereHas('stocks', fn ($query) => $query->where('available_quantity', '>', 0))
            ->whereBetween('expires_on', [today()->toDateString(), today()->addDays((int) $batches->lead_days)->endOfDay()])->get()
            ->each(fn (Batch $batch) => $this->schedule($batches, $batch, $batch->expires_on, __('Batch #:id of :item expires on :date.', [
                'id' => $batch->id, 'item' => $batch->purchaseOrderLine->item->name, 'date' => $batch->expires_on->format('d/m/Y'),
            ])));

        Vehicle::whereBetween('warranty_until_date', [today()->toDateString(), today()->addDays((int) $warranties->lead_days)->endOfDay()])->get()
            ->each(fn (Vehicle $vehicle) => $this->schedule($warranties, $vehicle, $vehicle->warranty_until_date, __('The warranty of :plate ends on :date.', [
                'plate' => $vehicle->plate, 'date' => $vehicle->warranty_until_date->format('d/m/Y'),
            ])));
    }

    private function schedule(Model $type, Model $entity, Carbon $dueOn, string $message): void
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
