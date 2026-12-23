<?php

namespace Tests\Feature;

use App\Actions\TriggerAlerts;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Models\Alert;
use App\Models\AssetLoan;
use App\Models\MaintenancePlan;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class TriggerAlertsTest extends TestCase
{
    use BuildsServiceScenarios;

    private TriggerAlerts $alerts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alerts = app(TriggerAlerts::class);
        $this->travelTo(Carbon::parse('2026-03-10 12:00'));
        $this->setting('maintenance_by_usage', '1');
        $this->setting('warranty_warning_km', '1000');
    }

    private function alertsOf(AlertTypeEnum $code)
    {
        return Alert::whereHas('alertType', fn ($query) => $query->where('code', $code->value));
    }

    public function test_overdue_loan_creates_one_alert_and_triggers_it(): void
    {
        $loan = AssetLoan::factory()->create(['expected_return_on' => today()->subDays(2), 'returned_on' => null]);

        $this->alerts->handle();

        $alert = $this->alertsOf(AlertTypeEnum::LoanOverdue)->sole();
        $this->assertSame($loan->id, $alert->entity_id);
        $this->assertSame(AlertStatusEnum::Triggered, $alert->status);
    }

    public function test_returned_loans_do_not_alert(): void
    {
        AssetLoan::factory()->create(['expected_return_on' => today()->subDays(2), 'returned_on' => today()->subDay()]);

        $this->alerts->handle();

        $this->assertSame(0, Alert::count());
    }

    public function test_running_twice_does_not_duplicate_alerts_or_deliveries(): void
    {
        AssetLoan::factory()->create(['expected_return_on' => today()->subDay(), 'returned_on' => null]);

        $this->alerts->handle();
        $deliveries = \App\Models\NotificationMessage::count();
        $second = $this->alerts->handle();

        $this->assertSame(1, $this->alertsOf(AlertTypeEnum::LoanOverdue)->count());
        $this->assertSame(0, $second);
        $this->assertSame($deliveries, \App\Models\NotificationMessage::count());
    }

    public function test_loan_due_today_and_due_soon_are_separate_types(): void
    {
        AssetLoan::factory()->create(['expected_return_on' => today(), 'returned_on' => null]);
        AssetLoan::factory()->create(['expected_return_on' => today()->addDay(), 'returned_on' => null]);

        $this->alerts->handle();

        $this->assertSame(1, $this->alertsOf(AlertTypeEnum::LoanDueToday)->count());
        $this->assertGreaterThanOrEqual(1, $this->alertsOf(AlertTypeEnum::LoanDueSoon)->count());
    }

    public function test_warranty_ending_by_date_alerts_once_inside_the_lead_window(): void
    {
        $vehicle = Vehicle::factory()->create(['warranty_until_date' => today()->addDays(3)]);
        Vehicle::factory()->create(['warranty_until_date' => today()->addYear()]);

        $this->alerts->handle();
        $this->alerts->handle();

        $alert = $this->alertsOf(AlertTypeEnum::WarrantyExpiration)->sole();
        $this->assertSame($vehicle->id, $alert->entity_id);
    }

    public function test_warranty_close_to_the_kilometer_limit_alerts(): void
    {
        $vehicle = Vehicle::factory()->create(['current_km' => 49500, 'warranty_until_km' => 50000, 'warranty_until_date' => null]);
        Vehicle::factory()->create(['current_km' => 10000, 'warranty_until_km' => 50000, 'warranty_until_date' => null]);

        $this->alerts->handle();

        $this->assertSame($vehicle->id, $this->alertsOf(AlertTypeEnum::WarrantyExpiration)->sole()->entity_id);
    }

    public function test_overdue_maintenance_plan_alerts_and_does_not_repeat_in_the_same_cycle(): void
    {
        $plan = MaintenancePlan::factory()->create([
            'vehicle_id' => Vehicle::factory()->create()->id,
            'interval_days' => 30,
            'last_done_on' => today()->subDays(40),
        ]);

        $this->alerts->handle();
        $this->alerts->handle();

        $this->assertSame($plan->id, $this->alertsOf(AlertTypeEnum::MaintenanceOverdue)->sole()->entity_id);
    }

    public function test_healthy_and_inactive_plans_do_not_alert(): void
    {
        MaintenancePlan::factory()->create(['interval_days' => 90, 'last_done_on' => today()]);
        MaintenancePlan::factory()->create(['interval_days' => 30, 'last_done_on' => today()->subDays(60), 'active' => false]);

        $this->alerts->handle();

        $this->assertSame(0, Alert::count());
    }

    public function test_alerts_scheduled_for_the_future_are_not_triggered_yet(): void
    {
        $type = app(\App\Actions\Notifier::class)->type(AlertTypeEnum::PartReplacement);
        $alert = Alert::create([
            'alert_type_id' => $type->id, 'entity' => 'vehicles', 'entity_id' => 1, 'message' => 'later',
            'notify_on' => today()->addDays(5), 'status' => AlertStatusEnum::Scheduled, 'created_on' => now(),
        ]);

        $this->alerts->handle();

        $this->assertSame(AlertStatusEnum::Scheduled, $alert->fresh()->status);
    }

    public function test_alert_whose_date_arrived_is_triggered_and_notifies_the_role(): void
    {
        $type = app(\App\Actions\Notifier::class)->type(AlertTypeEnum::PartReplacement);
        $alert = Alert::create([
            'alert_type_id' => $type->id, 'entity' => 'vehicles', 'entity_id' => 1, 'message' => 'now',
            'notify_on' => today(), 'status' => AlertStatusEnum::Scheduled, 'created_on' => now(),
        ]);
        $admin = $this->userWithRole(\App\Enums\RolesEnum::Admin);

        $this->assertSame(1, $this->alerts->handle());

        $this->assertSame(AlertStatusEnum::Triggered, $alert->fresh()->status);
        $this->assertDatabaseHas('notification_messages', ['alert_id' => $alert->id, 'user_id' => $admin->id]);
    }
}
