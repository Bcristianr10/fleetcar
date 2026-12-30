<?php

namespace Tests\Feature;

use App\Actions\CalculateIndicators;
use App\Enums\AlertTypeEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\Alert;
use App\Models\Indicator;
use App\Models\Pause;
use Carbon\CarbonImmutable;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class CalculateIndicatorsTest extends TestCase
{
    use BuildsServiceScenarios;

    private CarbonImmutable $month;

    protected function setUp(): void
    {
        parent::setUp();

        $this->month = CarbonImmutable::parse('2026-02-15');
    }

    private function indicator(string $code, ?float $threshold = null): Indicator
    {
        return Indicator::factory()->create(['code' => $code, 'threshold' => $threshold]);
    }

    private function closedOrder(array $attributes = [])
    {
        return $this->makeOrder(ServiceOrderStatusEnum::Closed, ['finished_at' => '2026-02-10 10:00:00', 'estimated_minutes' => 100, 'net_minutes' => 150, 'total_cost' => 500, ...$attributes]);
    }

    public function test_estimated_vs_actual_time_is_a_percentage_per_workshop_and_company(): void
    {
        $indicator = $this->indicator('ESTIMATED_VS_ACTUAL_TIME');
        $this->closedOrder();

        app(CalculateIndicators::class)->handle($this->month);

        $this->assertEquals(150.0, (float) $indicator->indicatorValues()->whereNull('vehicle_category')->sole()->value);
    }

    public function test_cost_per_vehicle_adds_closed_orders_of_the_month_only(): void
    {
        $indicator = $this->indicator('COST_PER_VEHICLE');
        $order = $this->closedOrder(['total_cost' => 300]);
        $this->closedOrder(['total_cost' => 999, 'finished_at' => '2026-01-10 10:00:00']);
        $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['total_cost' => 777]);

        app(CalculateIndicators::class)->handle($this->month);

        $value = $indicator->indicatorValues()->sole();
        $this->assertSame($order->serviceRequest->vehicle_id, $value->vehicle_id);
        $this->assertEquals(300.0, (float) $value->value);
    }

    public function test_pauses_are_counted_per_workshop(): void
    {
        $indicator = $this->indicator('PAUSES_BY_REASON');
        $order = $this->closedOrder();
        Pause::factory()->count(2)->create(['service_order_id' => $order->id, 'started_at' => '2026-02-11 08:00:00']);
        Pause::factory()->create(['service_order_id' => $order->id, 'started_at' => '2026-03-11 08:00:00']);

        app(CalculateIndicators::class)->handle($this->month);

        $this->assertEquals(2.0, (float) $indicator->indicatorValues()->whereNull('vehicle_category')->sole()->value);
    }

    public function test_recalculating_replaces_the_values_of_the_month(): void
    {
        $indicator = $this->indicator('COST_PER_VEHICLE');
        $order = $this->closedOrder(['total_cost' => 300]);
        app(CalculateIndicators::class)->handle($this->month);

        $order->update(['total_cost' => 450]);
        app(CalculateIndicators::class)->handle($this->month);

        $this->assertSame(1, $indicator->indicatorValues()->count());
        $this->assertEquals(450.0, (float) $indicator->indicatorValues()->sole()->value);
    }

    public function test_values_over_the_threshold_alert_once_even_when_recalculated(): void
    {
        $this->indicator('COST_PER_VEHICLE', 100);
        $order = $this->closedOrder(['total_cost' => 300]);
        $calculate = app(CalculateIndicators::class);

        $calculate->handle($this->month);
        $order->update(['total_cost' => 350]);
        $calculate->handle($this->month);

        $this->assertSame(1, Alert::whereHas('alertType', fn ($query) => $query->where('code', AlertTypeEnum::IndicatorThreshold->value))->count());
    }

    public function test_values_under_the_threshold_or_without_notification_do_not_alert(): void
    {
        $this->indicator('COST_PER_VEHICLE', 1000);
        $this->closedOrder(['total_cost' => 300]);
        app(CalculateIndicators::class)->handle($this->month);
        $this->assertSame(0, Alert::count());

        Indicator::query()->update(['threshold' => 10]);
        app(CalculateIndicators::class)->handle($this->month, notify: false);
        $this->assertSame(0, Alert::count());
    }
}
