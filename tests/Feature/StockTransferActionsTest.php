<?php

namespace Tests\Feature;

use App\Actions\CreateStockTransfer;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Workshop;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class StockTransferActionsTest extends TestCase
{
    use BuildsServiceScenarios;

    public function test_transfer_moves_oldest_layers_first_and_keeps_company_and_batch(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $old = $this->addStockLayer($order, $item, '5.000', '10.00');
        $new = $this->addStockLayer($order, $item, '10.000', '20.00');
        $destination = Workshop::factory()->create();

        $transfer = app(CreateStockTransfer::class)->handle($order->workshop_id, $destination->id, [
            ['item_id' => $item->id, 'company_id' => $order->company_id, 'quantity' => '8.000'],
        ], $this->userWithRole(RolesEnum::Office));

        $this->assertSame('0.000', $old->fresh()->available_quantity);
        $this->assertSame('7.000', $new->fresh()->available_quantity);
        $this->assertSame('5.000', Stock::where(['workshop_id' => $destination->id, 'batch_id' => $old->batch_id])->sole()->available_quantity);
        $this->assertSame('3.000', Stock::where(['workshop_id' => $destination->id, 'batch_id' => $new->batch_id])->sole()->available_quantity);
        $this->assertSame($order->company_id, Stock::where(['workshop_id' => $destination->id])->first()->company_id);
        $this->assertSame(2, $transfer->stockTransferLines()->count());
    }

    public function test_second_transfer_adds_to_the_existing_destination_layer(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $layer = $this->addStockLayer($order, $item, '10.000', '10.00');
        $destination = Workshop::factory()->create();
        $user = $this->userWithRole(RolesEnum::Office);
        $line = [['item_id' => $item->id, 'company_id' => $order->company_id, 'quantity' => '2.000']];

        app(CreateStockTransfer::class)->handle($order->workshop_id, $destination->id, $line, $user);
        app(CreateStockTransfer::class)->handle($order->workshop_id, $destination->id, $line, $user);

        $this->assertSame(1, Stock::where(['workshop_id' => $destination->id, 'batch_id' => $layer->batch_id])->count());
        $this->assertSame('4.000', Stock::where(['workshop_id' => $destination->id])->sole()->available_quantity);
        $this->assertSame('6.000', $layer->fresh()->available_quantity);
    }

    public function test_transfer_never_leaves_negative_stock_and_rolls_back(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $layer = $this->addStockLayer($order, $item, '3.000', '10.00');
        $destination = Workshop::factory()->create();

        try {
            app(CreateStockTransfer::class)->handle($order->workshop_id, $destination->id, [
                ['item_id' => $item->id, 'company_id' => $order->company_id, 'quantity' => '4.000'],
            ], $this->userWithRole(RolesEnum::Office));
            $this->fail('No hay stock suficiente.');
        } catch (ValidationException) {
            $this->assertSame('3.000', $layer->fresh()->available_quantity);
            $this->assertDatabaseCount('stock_transfers', 0);
        }
    }
}
