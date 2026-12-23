<?php

namespace Tests\Feature;

use App\Actions\RegisterGoodsReceipt;
use App\Enums\PaymentTermsEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GoodsReceiptActionsTest extends TestCase
{
    private RegisterGoodsReceipt $receipts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->receipts = app(RegisterGoodsReceipt::class);
    }

    private function order(PurchaseOrderStatusEnum $status = PurchaseOrderStatusEnum::Approved, PaymentTermsEnum $terms = PaymentTermsEnum::Cash): PurchaseOrder
    {
        return PurchaseOrder::factory()->create(['status' => $status, 'payment_terms' => $terms]);
    }

    private function line(PurchaseOrder $order, string $ordered = '10.000', string $factor = '1', ?string $destination = null): PurchaseOrderLine
    {
        return PurchaseOrderLine::factory()->create([
            'purchase_order_id' => $order->id, 'ordered_quantity' => $ordered, 'conversion_factor' => $factor, 'destination' => $destination,
        ]);
    }

    public function test_receiving_creates_a_batch_and_stock_in_the_workshop_of_the_order(): void
    {
        $order = $this->order();
        $line = $this->line($order);

        $receipt = $this->receipts->handle($order, [$line->id => ['quantity' => '4', 'actual_unit_cost' => '12.50']], User::factory()->create());

        $stock = Stock::where('workshop_id', $order->workshop_id)->where('company_id', $order->company_id)->sole();
        $this->assertSame('4.000', $stock->available_quantity);
        $this->assertSame('12.5000', $stock->batch->actual_unit_cost);
        $this->assertSame($receipt->id, $stock->batch->goods_receipt_id);
    }

    public function test_partial_receipt_leaves_the_order_partial_and_full_receipt_closes_it(): void
    {
        $order = $this->order();
        $line = $this->line($order, '10.000');
        $user = User::factory()->create();

        $this->receipts->handle($order, [$line->id => ['quantity' => '4', 'actual_unit_cost' => '1']], $user);
        $this->assertSame(PurchaseOrderStatusEnum::Partial, $order->fresh()->status);

        $this->receipts->handle($order, [$line->id => ['quantity' => '6', 'actual_unit_cost' => '1']], $user);
        $this->assertSame(PurchaseOrderStatusEnum::Closed, $order->fresh()->status);
    }

    public function test_receiving_more_than_ordered_is_allowed(): void
    {
        $order = $this->order();
        $line = $this->line($order, '2.000');

        $this->receipts->handle($order, [$line->id => ['quantity' => '5', 'actual_unit_cost' => '1']], User::factory()->create());

        $this->assertSame(PurchaseOrderStatusEnum::Closed, $order->fresh()->status);
        $this->assertSame('5.000', Stock::sole()->available_quantity);
    }

    public function test_package_quantity_is_converted_to_units_and_unit_cost(): void
    {
        $order = $this->order();
        $line = $this->line($order, '1.000', '100');

        $this->receipts->handle($order, [$line->id => ['quantity' => '1', 'actual_unit_cost' => '12']], User::factory()->create());

        $stock = Stock::sole();
        $this->assertSame('100.000', $stock->available_quantity);
        $this->assertSame('0.1200', $stock->batch->actual_unit_cost);
    }

    public function test_lines_without_quantity_are_skipped(): void
    {
        $order = $this->order();
        $received = $this->line($order);
        $skipped = $this->line($order);

        $this->receipts->handle($order, [$received->id => ['quantity' => '1', 'actual_unit_cost' => '1'], $skipped->id => ['quantity' => '0', 'actual_unit_cost' => '1']], User::factory()->create());

        $this->assertSame(1, Stock::count());
    }

    public function test_only_approved_or_partial_orders_are_receivable(): void
    {
        foreach ([PurchaseOrderStatusEnum::PendingApproval, PurchaseOrderStatusEnum::Rejected, PurchaseOrderStatusEnum::Closed, PurchaseOrderStatusEnum::Cancelled] as $status) {
            $order = $this->order($status);
            $line = $this->line($order);

            try {
                $this->receipts->handle($order, [$line->id => ['quantity' => '1', 'actual_unit_cost' => '1']], User::factory()->create());
                $this->fail("No debe recibirse una orden {$status->value}.");
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(0, Stock::count());
    }

    public function test_credit_purchase_requires_a_destination_on_every_received_line(): void
    {
        $order = $this->order(terms: PaymentTermsEnum::Credit);
        $line = $this->line($order);

        try {
            $this->receipts->handle($order, [$line->id => ['quantity' => '1', 'actual_unit_cost' => '1']], User::factory()->create());
            $this->fail('La compra a crédito exige destino.');
        } catch (ValidationException) {
            $this->assertSame(0, Stock::count());
            $this->assertSame(0, $order->goodsReceipts()->count(), 'La transacción debe revertirse completa.');
        }

        $this->receipts->handle($order, [$line->id => ['quantity' => '1', 'actual_unit_cost' => '1', 'destination_ref' => 'STOCK']], User::factory()->create());
        $this->assertSame(1, Stock::count());
    }
}
