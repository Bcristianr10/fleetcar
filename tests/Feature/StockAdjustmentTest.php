<?php

namespace Tests\Feature;

use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\Item;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use BuildsServiceScenarios;

    private function url(array $query): string
    {
        return route('inventory.adjust.update', $query);
    }

    public function test_admin_lowers_stock_taking_from_the_oldest_layers_first_and_logs_it(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $old = $this->addStockLayer($order, $item, '5.000', '10.00');
        $new = $this->addStockLayer($order, $item, '5.000', '20.00');
        $query = ['item_id' => $item->id, 'workshop_id' => $order->workshop_id, 'company_id' => $order->company_id];

        $this->actingAsRole(RolesEnum::Admin)->post($this->url($query), ['quantity' => '4', 'reason' => 'Count'])
            ->assertRedirect(route('inventory.index'));

        $this->assertSame('0.000', $old->fresh()->available_quantity);
        $this->assertSame('4.000', $new->fresh()->available_quantity);
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $new->batch_id]);
    }

    public function test_admin_raising_stock_adds_to_the_newest_layer(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $old = $this->addStockLayer($order, $item, '5.000', '10.00');
        $new = $this->addStockLayer($order, $item, '5.000', '20.00');
        $query = ['item_id' => $item->id, 'workshop_id' => $order->workshop_id, 'company_id' => $order->company_id];

        $this->actingAsRole(RolesEnum::Admin)->post($this->url($query), ['quantity' => '12', 'reason' => 'Found'])->assertRedirect();

        $this->assertSame('5.000', $old->fresh()->available_quantity);
        $this->assertSame('7.000', $new->fresh()->available_quantity);
    }

    public function test_reason_and_quantity_are_required(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $this->addStockLayer($order, $item, '5.000', '10.00');
        $query = ['item_id' => $item->id, 'workshop_id' => $order->workshop_id, 'company_id' => $order->company_id];

        $this->actingAsRole(RolesEnum::Admin)->post($this->url($query), [])->assertSessionHasErrors(['quantity', 'reason']);
    }

    public function test_unknown_layers_return_404_and_non_admins_are_forbidden(): void
    {
        $query = ['item_id' => 999, 'workshop_id' => 999, 'company_id' => 999];

        $this->actingAsRole(RolesEnum::Admin)->post($this->url($query), ['quantity' => '1', 'reason' => 'x'])->assertNotFound();
        $this->actingAsRole(RolesEnum::Office)->post($this->url($query), ['quantity' => '1', 'reason' => 'x'])->assertForbidden();
    }
}
