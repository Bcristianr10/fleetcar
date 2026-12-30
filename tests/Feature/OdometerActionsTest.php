<?php

namespace Tests\Feature;

use App\Actions\OdometerActions;
use App\Enums\OdometerReadingStatusEnum;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class OdometerActionsTest extends TestCase
{
    use BuildsServiceScenarios;

    private OdometerActions $odometer;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->odometer = app(OdometerActions::class);
        $this->user = User::factory()->create();
        $this->travelTo(Carbon::parse('2026-03-10 12:00'));
    }

    private function vehicle(array $attributes = []): Vehicle
    {
        return Vehicle::factory()->create(['current_km' => 1000, 'average_daily_km' => 50, ...$attributes]);
    }

    public function test_first_reading_updates_the_vehicle_and_is_valid(): void
    {
        $vehicle = $this->vehicle();

        $reading = $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 1200], $this->user->id, now());

        $this->assertSame(OdometerReadingStatusEnum::Valid, $reading->status);
        $this->assertSame(1200, $vehicle->fresh()->current_km);
    }

    public function test_lower_reading_without_justification_is_a_warning_and_keeps_current_km(): void
    {
        $vehicle = $this->vehicle();

        $reading = $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 900], $this->user->id, now());

        $this->assertSame(OdometerReadingStatusEnum::Warning, $reading->status);
        $this->assertSame(1000, $vehicle->fresh()->current_km);
        $this->assertDatabaseHas('alerts', ['entity' => 'odometer_readings', 'entity_id' => $reading->id]);
    }

    public function test_lower_reading_with_justification_is_accepted_as_a_meter_change(): void
    {
        $vehicle = $this->vehicle();

        $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 100, 'justification' => 'Odometer replaced'], $this->user->id, now());

        $this->assertSame(100, $vehicle->fresh()->current_km);
    }

    public function test_jump_above_the_daily_limit_is_flagged(): void
    {
        $this->setting('max_daily_km', '100');
        $vehicle = $this->vehicle();
        $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 1000], $this->user->id, now()->subDay());

        $reasons = $this->odometer->unusualReasons($vehicle->fresh(), 1500, null, now());

        $this->assertNotEmpty($reasons);
    }

    public function test_reading_within_the_daily_limit_is_not_flagged(): void
    {
        $this->setting('max_daily_km', '100');
        $vehicle = $this->vehicle();
        $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 1000], $this->user->id, now()->subDay());

        $this->assertSame([], $this->odometer->unusualReasons($vehicle->fresh(), 1080, null, now()));
    }

    public function test_an_older_reading_does_not_overwrite_a_newer_one(): void
    {
        $vehicle = $this->vehicle();
        $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 1100], $this->user->id, now());

        $this->odometer->record(['vehicle_id' => $vehicle->id, 'km' => 1050], $this->user->id, now()->subDays(2));

        $this->assertSame(1100, $vehicle->fresh()->current_km);
    }

    public function test_hours_reading_updates_current_hours(): void
    {
        $vehicle = $this->vehicle(['current_hours' => 10]);

        $this->odometer->record(['vehicle_id' => $vehicle->id, 'hours' => 12.34], $this->user->id, now());

        $this->assertEquals(12.3, (float) $vehicle->fresh()->current_hours);
    }

    public function test_payload_needs_km_or_hours_and_an_existing_vehicle(): void
    {
        $vehicle = $this->vehicle();

        foreach ([['vehicle_id' => $vehicle->id], ['vehicle_id' => 999999, 'km' => 5], ['vehicle_id' => $vehicle->id, 'km' => -1]] as $payload) {
            try {
                $this->odometer->record($payload, $this->user->id, now());
                $this->fail('La lectura debía rechazarse.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
