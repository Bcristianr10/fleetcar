<?php

namespace Tests\Feature;

use App\Actions\MaintenanceSchedule;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\MaintenancePlan;
use App\Models\ServiceOrderLabor;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class MaintenanceScheduleTest extends TestCase
{
    use BuildsServiceScenarios;

    private MaintenanceSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schedule = app(MaintenanceSchedule::class);
        $this->travelTo(Carbon::parse('2026-03-10 12:00'));
        $this->setting('maintenance_by_usage', '1');
        $this->setting('maintenance_warn_days', '7');
        $this->setting('maintenance_warn_km', '1000');
    }

    private function plan(array $attributes = [], array $vehicle = []): MaintenancePlan
    {
        return MaintenancePlan::factory()->create([
            'vehicle_id' => Vehicle::factory()->create(['current_km' => 10000, 'average_daily_km' => 100, ...$vehicle])->id,
            'interval_days' => null,
            'last_done_on' => today(),
            ...$attributes,
        ]);
    }

    public function test_plan_by_days_is_ok_overdue_or_warning(): void
    {
        $this->assertSame('OK', $this->schedule->status($this->plan(['interval_days' => 90]))['state']);
        $this->assertSame('WARNING', $this->schedule->status($this->plan(['interval_days' => 90, 'last_done_on' => today()->subDays(85)]))['state']);
        $this->assertSame('OVERDUE', $this->schedule->status($this->plan(['interval_days' => 90, 'last_done_on' => today()->subDays(90)]))['state']);
    }

    public function test_plan_by_kilometers_uses_the_vehicle_meter(): void
    {
        $plan = $this->plan(['interval_meter' => 5000, 'last_done_meter' => 6000]);

        $status = $this->schedule->status($plan);

        $this->assertSame(1000, $status['remaining']['km']);
        $this->assertSame('WARNING', $status['state']);
        $this->assertSame('km', $status['trigger']);
    }

    public function test_usage_is_ignored_when_the_setting_is_off(): void
    {
        $this->setting('maintenance_by_usage', '0');
        $plan = $this->plan(['interval_days' => 90, 'interval_meter' => 5000, 'last_done_meter' => 1000]);

        $status = $this->schedule->status($plan);

        $this->assertNull($status['remaining']['km']);
        $this->assertSame('OK', $status['state']);
    }

    public function test_plan_warning_overrides_the_system_default(): void
    {
        $plan = $this->plan(['interval_meter' => 5000, 'last_done_meter' => 6000, 'warn_km' => 200]);

        $this->assertSame('OK', $this->schedule->status($plan)['state']);
    }

    public function test_refresh_projects_usage_with_the_daily_average(): void
    {
        $plan = $this->plan(['interval_meter' => 5000, 'last_done_meter' => 6000]);

        $this->schedule->refresh($plan);

        // Faltan 1000 km a 100 km por día: 10 días.
        $this->assertSame('2026-03-20', $plan->fresh()->next_due_on->toDateString());
        $this->assertSame('2026-03-20', $plan->vehicle->fresh()->next_service_on->toDateString());
    }

    public function test_overdue_plan_is_due_today(): void
    {
        $plan = $this->plan(['interval_meter' => 1000, 'last_done_meter' => 5000]);

        $this->schedule->refresh($plan);

        $this->assertSame('2026-03-10', $plan->fresh()->next_due_on->toDateString());
    }

    public function test_vehicle_next_service_is_the_closest_active_plan(): void
    {
        $vehicle = Vehicle::factory()->create();
        MaintenancePlan::factory()->create(['vehicle_id' => $vehicle->id, 'next_due_on' => today()->addDays(30)]);
        MaintenancePlan::factory()->create(['vehicle_id' => $vehicle->id, 'next_due_on' => today()->addDays(10)]);
        MaintenancePlan::factory()->create(['vehicle_id' => $vehicle->id, 'next_due_on' => today()->addDay(), 'active' => false]);

        $this->schedule->syncVehicleService($vehicle);

        $this->assertSame('2026-03-20', $vehicle->fresh()->next_service_on->toDateString());
    }

    public function test_completing_an_order_resets_the_plans_of_its_jobs(): void
    {
        $plan = $this->plan(['interval_days' => 90, 'last_done_on' => today()->subDays(100)]);
        $order = $this->makeOrder(ServiceOrderStatusEnum::PendingApproval, ['finished_at' => now()]);
        $order->serviceRequest->update(['vehicle_id' => $plan->vehicle_id, 'mileage' => 10500]);
        ServiceOrderLabor::factory()->create(['service_order_id' => $order->id, 'job_type_id' => $plan->job_type_id]);

        $done = $this->schedule->complete($order->fresh(), now());

        $plan->refresh();
        $this->assertCount(1, $done);
        $this->assertSame('2026-03-10', $plan->last_done_on->toDateString());
        $this->assertSame(10500, (int) $plan->last_done_meter);
        $this->assertSame('2026-06-08', $plan->next_due_on->toDateString());
    }

    public function test_an_old_record_does_not_move_back_a_more_recent_maintenance(): void
    {
        $plan = $this->plan(['interval_days' => 90, 'last_done_on' => today()]);
        $order = $this->makeOrder(ServiceOrderStatusEnum::PendingApproval, ['finished_at' => now()]);
        $order->serviceRequest->update(['vehicle_id' => $plan->vehicle_id]);
        ServiceOrderLabor::factory()->create(['service_order_id' => $order->id, 'job_type_id' => $plan->job_type_id]);

        $this->assertCount(0, $this->schedule->complete($order->fresh(), now()->subDays(30)));
        $this->assertSame('2026-03-10', $plan->fresh()->last_done_on->toDateString());
    }

    public function test_non_tractor_with_days_is_scheduled_by_days_only(): void
    {
        $plan = $this->plan(['interval_days' => 90, 'interval_meter' => 5000, 'last_done_meter' => 6000]);

        $this->schedule->refresh($plan);

        $this->assertSame('2026-06-08', $plan->fresh()->next_due_on->toDateString());
    }
}
