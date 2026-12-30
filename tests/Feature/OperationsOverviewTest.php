<?php

namespace Tests\Feature;

use App\Actions\OperationsOverview;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\AssetLoan;
use App\Models\MaintenancePlan;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class OperationsOverviewTest extends TestCase
{
    use BuildsServiceScenarios;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-03-10 12:00'));
    }

    /** @return array<string, array<string, mixed>> */
    private function cards(RolesEnum $role = RolesEnum::Admin, ?array $fleet = null): array
    {
        return collect(app(OperationsOverview::class)->handle($this->userWithRole($role), null, $fleet)['cards'])->keyBy(fn (array $card): string => $card['label'])->all();
    }

    public function test_fleet_availability_card_uses_the_ready_percentage_for_its_color(): void
    {
        $this->assertSame('success', $this->cards(fleet: ['ready' => 9, 'workshop' => 1, 'down' => 0])['Fleet availability']['color']);
        $this->assertSame('warning', $this->cards(fleet: ['ready' => 8, 'workshop' => 1, 'down' => 1])['Fleet availability']['color']);
        $this->assertSame('danger', $this->cards(fleet: ['ready' => 1, 'workshop' => 1, 'down' => 1])['Fleet availability']['color']);
        $this->assertSame('90%', $this->cards(fleet: ['ready' => 9, 'workshop' => 1, 'down' => 0])['Fleet availability']['value']);
    }

    public function test_overdue_loans_turn_the_card_red(): void
    {
        $this->assertSame('success', $this->cards()['Overdue loans']['color']);

        AssetLoan::factory()->create(['returned_on' => null, 'expected_return_on' => today()->subDays(2)]);

        $card = $this->cards()['Overdue loans'];
        $this->assertSame('danger', $card['color']);
        $this->assertSame('1', $card['value']);
    }

    public function test_orders_open_for_three_days_or_more_are_stalled(): void
    {
        $stalled = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $stalled->serviceRequest->update(['date' => now()->subDays(5)]);
        $fresh = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $fresh->serviceRequest->update(['date' => now()->subDay()]);
        $old = $this->makeOrder(ServiceOrderStatusEnum::Closed);
        $old->serviceRequest->update(['date' => now()->subDays(30)]);

        $this->assertSame('1', $this->cards()['Stalled orders']['value']);
    }

    public function test_maintenance_card_counts_overdue_plans(): void
    {
        MaintenancePlan::factory()->create(['next_due_on' => today()->subDays(3), 'active' => true]);
        MaintenancePlan::factory()->create(['next_due_on' => today()->addDays(30), 'active' => true]);
        MaintenancePlan::factory()->create(['next_due_on' => today()->subDays(3), 'active' => false]);

        $card = $this->cards()['Maintenance up to date'];

        $this->assertSame('50%', $card['value']);
        $this->assertNotSame('success', $card['color']);
    }

    public function test_preventive_share_compares_preventive_with_the_total_of_the_month(): void
    {
        $vehicle = Vehicle::factory()->create();
        ServiceRequest::factory()->count(3)->create(['vehicle_id' => $vehicle->id, 'type' => ServiceRequestTypeEnum::Preventive, 'date' => now()]);
        ServiceRequest::factory()->create(['vehicle_id' => $vehicle->id, 'type' => ServiceRequestTypeEnum::Corrective, 'date' => now()]);

        $card = $this->cards()['Preventive work share'];

        $this->assertSame('75%', $card['value']);
        $this->assertSame('success', $card['color']);
    }

    public function test_equipment_with_three_correctives_in_ninety_days_is_listed(): void
    {
        $vehicle = Vehicle::factory()->create(['plate' => 'REP123']);
        ServiceRequest::factory()->count(3)->create(['vehicle_id' => $vehicle->id, 'type' => ServiceRequestTypeEnum::Corrective, 'date' => now()->subDays(10)]);
        ServiceRequest::factory()->count(2)->create(['vehicle_id' => Vehicle::factory()->create()->id, 'type' => ServiceRequestTypeEnum::Corrective, 'date' => now()->subDays(10)]);

        $lists = collect(app(OperationsOverview::class)->handle($this->userWithRole(RolesEnum::Admin), null, null)['lists'])->keyBy('title');

        $rows = $lists['Equipment with repeated failures']['rows'];
        $this->assertCount(1, $rows);
        $this->assertSame('REP123', $rows[0]['title']);
    }

    public function test_cards_depend_on_the_permissions_of_the_user(): void
    {
        $mechanic = $this->cards(RolesEnum::Mechanic);

        $this->assertArrayNotHasKey('Maintenance cost this month', $mechanic);
        $this->assertArrayNotHasKey('Overdue loans', $mechanic);
        $this->assertArrayHasKey('Maintenance cost this month', $this->cards(RolesEnum::Admin));
    }
}
