<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Models\Alert;
use App\Models\MaintenancePlan;
use App\Models\SystemSetting;
use App\Models\Vehicle;
use App\Models\ServiceOrder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Fechas del mantenimiento preventivo: por días, por uso del equipo, o lo que llegue primero. */
class MaintenanceSchedule
{
    /** Si está apagado ('maintenance_by_usage'), solo cuentan los días. */
    public static function usesMeter(): bool
    {
        return SystemSetting::find('maintenance_by_usage')?->value === '1';
    }

    /** Recalcula todos los planes de equipos, p. ej. al cambiar el modo de cálculo. */
    public function refreshAll(): void
    {
        MaintenancePlan::with('vehicle')->whereNotNull('vehicle_id')->get()->each(fn (MaintenancePlan $plan) => $this->refresh($plan));
    }

    /** Recalcula la próxima fecha; el uso se proyecta con el promedio diario del equipo. */
    public function refresh(MaintenancePlan $plan): void
    {
        $vehicle = $plan->vehicle()->first();
        $daily = (float) $vehicle->average_daily_km;
        $remaining = $plan->interval_meter && self::usesMeter() ? (int) $plan->last_done_meter + $plan->interval_meter - $vehicle->current_km : null;

        $next = collect([
            $plan->interval_days ? CarbonImmutable::parse($plan->last_done_on ?? today())->addDays($plan->interval_days) : null,
            match (true) {
                $remaining === null => null,
                $remaining <= 0 => CarbonImmutable::today(),
                $daily > 0 => CarbonImmutable::today()->addDays((int) floor($remaining / $daily)),
                default => null,
            },
        ])->filter()->min();

        $plan->update(['next_due_on' => $next]);
    }

    /** Al cerrar una orden, los planes de sus trabajos quedan cumplidos. */
    public function complete(ServiceOrder $order, CarbonInterface $at): Collection
    {
        $request = $order->serviceRequest;

        return MaintenancePlan::where('vehicle_id', $request->vehicle_id)
            ->whereIn('job_type_id', $order->labors()->pluck('job_type_id'))->get()
            // Un registro antiguo no retrocede un mantenimiento más reciente.
            ->filter(fn (MaintenancePlan $plan): bool => $plan->last_done_on === null || $plan->last_done_on->toDateString() <= $at->toDateString())
            ->each(function (MaintenancePlan $plan) use ($request, $at): void {
                $plan->update(['last_done_on' => $at->toDateString(), 'last_done_meter' => $request->mileage]);
                $request->update(['maintenance_plan_id' => $plan->id]);
                $this->closeAlerts($plan, AlertStatusEnum::Handled);
                $this->refresh($plan);
            });
    }

    /** Una plantilla de categoría se refleja en cada equipo de esa categoría. */
    public function syncTemplate(MaintenancePlan $template): void
    {
        Vehicle::where('category', $template->category)->get()->each(fn (Vehicle $vehicle) => $this->syncJob($vehicle, $template));
    }

    /** Quita lo heredado de otra categoría y agrega lo de la actual. */
    public function syncVehicle(Vehicle $vehicle): void
    {
        MaintenancePlan::where('vehicle_id', $vehicle->id)->whereNotNull('template_id')
            ->whereHas('template', fn ($query) => $query->where('category', '!=', $vehicle->category?->value ?? ''))
            ->get()->each(fn (MaintenancePlan $plan) => $this->remove($plan));

        if ($vehicle->category !== null) {
            MaintenancePlan::whereNull('vehicle_id')->where('category', $vehicle->category->value)->get()
                ->each(fn (MaintenancePlan $template) => $this->syncJob($vehicle, $template));
        }
    }

    /** Un plan propio del equipo para el mismo trabajo reemplaza al de la categoría. */
    private function syncJob(Vehicle $vehicle, MaintenancePlan $template): void
    {
        $instance = MaintenancePlan::where(['vehicle_id' => $vehicle->id, 'template_id' => $template->id])->first();

        if (MaintenancePlan::where(['vehicle_id' => $vehicle->id, 'job_type_id' => $template->job_type_id])->whereNull('template_id')->exists()) {
            $instance && $this->remove($instance);

            return;
        }

        $instance ??= new MaintenancePlan([
            'vehicle_id' => $vehicle->id,
            'job_type_id' => $template->job_type_id,
            'template_id' => $template->id,
            'last_done_on' => today(),
            'last_done_meter' => $vehicle->current_km,
        ]);
        $instance->fill([
            'interval_days' => $template->interval_days,
            'interval_meter' => $template->interval_meter,
            'active' => $template->active && ! $instance->is_excluded,
        ])->save();
        $this->refresh($instance);
    }

    public function remove(MaintenancePlan $plan): void
    {
        $this->closeAlerts($plan, AlertStatusEnum::Cancelled);
        $plan->delete();
    }

    /** Un plan vencido por datos antiguos queda con un aviso ya atendido, para que no se dispare. */
    public function silenceOverdue(MaintenancePlan $plan): void
    {
        if (! $plan->next_due_on?->lt(today()) || Alert::where(['entity' => $plan->getTable(), 'entity_id' => $plan->id, 'status' => AlertStatusEnum::Handled])->whereDate('due_on', $plan->next_due_on)->exists()) {
            return;
        }

        Alert::create([
            'alert_type_id' => app(Notifier::class)->type(AlertTypeEnum::MaintenanceDue)->id,
            'entity' => $plan->getTable(),
            'entity_id' => $plan->id,
            'message' => str(__(':plate needs ":job" on :date.', ['plate' => $plan->vehicle->plate, 'job' => $plan->jobType->name, 'date' => $plan->next_due_on->format('d/m/Y')]))->limit(497)->value(),
            'due_on' => $plan->next_due_on,
            'status' => AlertStatusEnum::Handled,
            'handled_at' => now(),
            'created_on' => now(),
        ]);
    }

    public function closeAlerts(MaintenancePlan $plan, AlertStatusEnum $status): void
    {
        Alert::where(['entity' => $plan->getTable(), 'entity_id' => $plan->id])
            ->whereIn('status', [AlertStatusEnum::Scheduled, AlertStatusEnum::Triggered])
            ->update(['status' => $status, 'handled_at' => now()]);
    }

    /**
     * Fechas en que cada plan cae dentro del mes. Lo atrasado se muestra en el mes actual.
     *
     * @param  Collection<int, MaintenancePlan>  $plans  con su vehículo cargado
     * @return Collection<int, array{date: CarbonImmutable, plan: MaintenancePlan, overdue: bool}>
     */
    public function month(Collection $plans, CarbonImmutable $month): Collection
    {
        $today = CarbonImmutable::today();
        $end = $month->endOfMonth();

        return $plans->flatMap(function (MaintenancePlan $plan) use ($month, $end, $today): array {
            if ($plan->next_due_on === null) {
                return [];
            }

            $date = CarbonImmutable::parse($plan->next_due_on);
            $rows = [];

            if ($date->lt($today)) {
                if ($month->isSameMonth($today)) {
                    $rows[] = ['date' => $date, 'plan' => $plan, 'overdue' => true];
                }

                // Las siguientes se proyectan como si se hiciera hoy.
                $date = $today;
            }

            $step = $this->stepDays($plan);

            if ($rows !== [] && $step !== null) {
                $date = $date->addDays($step);
            }

            while ($date->lte($end)) {
                if ($date->gte($month) && ! ($rows !== [] && $rows[0]['date']->equalTo($date))) {
                    $rows[] = ['date' => $date, 'plan' => $plan, 'overdue' => false];
                }

                if ($step === null) {
                    break;
                }

                $date = $date->addDays($step);
            }

            return $rows;
        })->sortBy('date')->values();
    }

    private function stepDays(MaintenancePlan $plan): ?int
    {
        $daily = (float) $plan->vehicle->average_daily_km;

        return collect([
            $plan->interval_days,
            $plan->interval_meter && $daily > 0 && self::usesMeter() ? max(1, (int) floor($plan->interval_meter / $daily)) : null,
        ])->filter()->min();
    }
}
