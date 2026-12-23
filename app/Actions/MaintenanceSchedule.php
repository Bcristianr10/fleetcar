<?php

namespace App\Actions;

use App\Enums\AlertStatusEnum;
use App\Enums\AssetCategoryEnum;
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

    /**
     * Las mulas se programan por horas, kilómetros o días (lo que llegue primero); el resto, por días.
     * Un plan sin días propios usa el medidor del equipo, como antes.
     */
    public static function usesUsageFor(MaintenancePlan $plan, Vehicle $vehicle): bool
    {
        return self::usesMeter() && ($vehicle->category === AssetCategoryEnum::Tractor || ! $plan->interval_days);
    }

    /** Anticipación del aviso: la del plan o, si no tiene, la del sistema. */
    private function warning(MaintenancePlan $plan, string $meter): int
    {
        return (int) ($plan->{"warn_{$meter}"} ?? SystemSetting::find("maintenance_warn_{$meter}")?->value ?? ['hours' => 30, 'km' => 1000, 'days' => 7][$meter]);
    }

    /**
     * Cuánto falta para el servicio por cada medida y en qué estado está el plan.
     *
     * @return array{state: string, trigger: ?string, remaining: array{hours: ?float, km: ?int, days: ?int}}
     */
    public function status(MaintenancePlan $plan): array
    {
        $vehicle = $plan->vehicle;
        $usage = self::usesUsageFor($plan, $vehicle);
        $remaining = [
            'hours' => $usage && $plan->interval_hours ? round((float) $plan->last_done_hours + $plan->interval_hours - (float) $vehicle->current_hours, 1) : null,
            'km' => $usage && $plan->interval_meter ? (int) $plan->last_done_meter + $plan->interval_meter - (int) $vehicle->current_km : null,
            'days' => $plan->interval_days ? (int) today()->diffInDays(CarbonImmutable::parse($plan->last_done_on ?? today())->addDays($plan->interval_days), false) : null,
        ];

        // Vencido al llegar a cero; con aviso al entrar en el margen. Gana la medida que primero lo cumple.
        foreach (['OVERDUE' => fn (string $meter): bool => $remaining[$meter] <= 0, 'WARNING' => fn (string $meter): bool => $remaining[$meter] <= $this->warning($plan, $meter)] as $state => $reached) {
            foreach (['hours', 'km', 'days'] as $meter) {
                if ($remaining[$meter] !== null && $reached($meter)) {
                    return ['state' => $state, 'trigger' => $meter, 'remaining' => $remaining];
                }
            }
        }

        return ['state' => 'OK', 'trigger' => null, 'remaining' => $remaining];
    }

    /** @param  array{trigger: ?string, remaining: array{hours: ?float, km: ?int, days: ?int}}  $status */
    public function remainingText(array $status): string
    {
        $left = $status['remaining'][$status['trigger']];
        $unit = ['hours' => 'h', 'km' => 'km', 'days' => __('days')][$status['trigger']];

        return $left > 0 ? __(':left :unit left', ['left' => (float) $left, 'unit' => $unit]) : __(':left :unit past the limit', ['left' => abs((float) $left), 'unit' => $unit]);
    }

    /** Recalcula todos los planes de equipos, p. ej. al cambiar el modo de cálculo. */
    public function refreshAll(): void
    {
        MaintenancePlan::with('vehicle')->whereNotNull('vehicle_id')->get()->each(fn (MaintenancePlan $plan) => $this->refresh($plan));
    }

    /** Recalcula la próxima fecha; el uso se proyecta con el promedio diario del equipo. */
    public function refresh(MaintenancePlan $plan): void
    {
        $plan->setRelation('vehicle', $vehicle = $plan->vehicle()->first());
        $remaining = $this->status($plan)['remaining'];
        // Cada medida se proyecta con su promedio diario; vencida, cae hoy.
        $project = fn (?float $left, float $daily): ?CarbonImmutable => match (true) {
            $left === null => null,
            $left <= 0 => CarbonImmutable::today(),
            $daily > 0 => CarbonImmutable::today()->addDays((int) floor($left / $daily)),
            default => null,
        };

        $plan->update(['next_due_on' => collect([
            $plan->interval_days ? CarbonImmutable::parse($plan->last_done_on ?? today())->addDays($plan->interval_days) : null,
            $project($remaining['km'], (float) $vehicle->average_daily_km),
            $project($remaining['hours'], (float) $vehicle->average_daily_hours),
        ])->filter()->min()]);

        $this->syncVehicleService($vehicle);
    }

    /** El próximo servicio del equipo es el más cercano de sus planes activos. */
    public function syncVehicleService(Vehicle $vehicle): void
    {
        $vehicle->update(['next_service_on' => MaintenancePlan::where('vehicle_id', $vehicle->id)->where('active', true)->min('next_due_on')]);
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
                $vehicle = $plan->vehicle()->first();
                $plan->update(['last_done_on' => $at->toDateString(), 'last_done_meter' => $request->mileage, 'last_done_hours' => $vehicle->current_hours]);
                $vehicle->update(['last_service_on' => $at->toDateString(), 'last_service_km' => $request->mileage, 'last_service_hours' => $vehicle->current_hours]);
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
            'last_done_hours' => $vehicle->current_hours,
        ]);
        $instance->fill([
            'interval_days' => $template->interval_days,
            'interval_meter' => $template->interval_meter,
            'interval_hours' => $template->interval_hours,
            'warn_hours' => $template->warn_hours,
            'warn_km' => $template->warn_km,
            'warn_days' => $template->warn_days,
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
        $usage = self::usesUsageFor($plan, $plan->vehicle);
        $every = fn (?int $interval, float $daily): ?int => $usage && $interval && $daily > 0 ? max(1, (int) floor($interval / $daily)) : null;

        return collect([
            $plan->interval_days,
            $every($plan->interval_meter, (float) $plan->vehicle->average_daily_km),
            $every($plan->interval_hours, (float) $plan->vehicle->average_daily_hours),
        ])->filter()->min();
    }
}
