<?php

namespace Tests\Feature;

use App\Actions\PurchaseOrderActions;
use App\Enums\PaymentTermsEnum;
use App\Enums\PermissionsEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Models\Company;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PurchaseOrderActionsTest extends TestCase
{
    private PurchaseOrderActions $purchases;

    protected function setUp(): void
    {
        parent::setUp();

        $this->purchases = app(PurchaseOrderActions::class);
    }

    private function payload(array $lines = []): array
    {
        return [
            'supplier_id' => Supplier::factory()->create()->id,
            'company_id' => Company::factory()->create()->id,
            'workshop_id' => Workshop::factory()->create()->id,
            'lines' => $lines ?: [['item_id' => Item::factory()->create()->id, 'ordered_quantity' => 5, 'estimated_cost' => 10]],
        ];
    }

    private function order(PurchaseOrderStatusEnum $status, ?User $creator = null): PurchaseOrder
    {
        return PurchaseOrder::factory()->create([
            'status' => $status,
            'created_by' => ($creator ?? User::factory()->create())->id,
            'payment_terms' => PaymentTermsEnum::Cash,
        ]);
    }

    public function test_save_creates_a_pending_order_with_its_lines_and_raises_an_alert(): void
    {
        $user = User::factory()->create();

        $order = $this->purchases->save($this->payload(), $user);

        $this->assertSame(PurchaseOrderStatusEnum::PendingApproval, $order->status);
        $this->assertSame($user->id, $order->created_by);
        $this->assertCount(1, $order->purchaseOrderLines);
        $this->assertDatabaseHas('alerts', ['entity' => 'purchase_orders', 'entity_id' => $order->id]);
    }

    public function test_editing_a_rejected_order_sends_it_back_to_approval_and_replaces_lines(): void
    {
        $order = $this->order(PurchaseOrderStatusEnum::Rejected);
        PurchaseOrderLine::factory()->create(['purchase_order_id' => $order->id]);

        $saved = $this->purchases->save([...$this->payload(), 'supplier_id' => $order->supplier_id], User::factory()->create(), $order);

        $this->assertSame(PurchaseOrderStatusEnum::PendingApproval, $saved->status);
        $this->assertNull($saved->rejection_reason);
        $this->assertSame(1, $saved->purchaseOrderLines()->count());
    }

    public function test_an_approved_order_cannot_be_edited(): void
    {
        $order = $this->order(PurchaseOrderStatusEnum::Approved);

        $this->expectException(ValidationException::class);
        $this->purchases->save($this->payload(), User::factory()->create(), $order);
    }

    public function test_destination_translates_stock_and_vehicle_references(): void
    {
        $this->assertSame(['destination' => null, 'vehicle_id' => null], $this->purchases->destination(null));
        $this->assertSame('STOCK', $this->purchases->destination('STOCK')['destination']->value);
        $this->assertSame(7, $this->purchases->destination('7')['vehicle_id']);
    }

    public function test_approve_sets_status_and_approver(): void
    {
        $order = $this->order(PurchaseOrderStatusEnum::PendingApproval);
        $approver = User::factory()->create();

        $this->purchases->approve($order, $approver);

        $order->refresh();
        $this->assertSame(PurchaseOrderStatusEnum::Approved, $order->status);
        $this->assertSame($approver->id, $order->approved_by);
    }

    public function test_creator_cannot_approve_their_own_order_without_permission(): void
    {
        $creator = User::factory()->create();
        $order = $this->order(PurchaseOrderStatusEnum::PendingApproval, $creator);

        try {
            $this->purchases->approve($order, $creator);
            $this->fail('No debe poder autoaprobarse.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $creator->givePermissionTo(PermissionsEnum::ApproveOwnPurchaseOrders->value);
        $this->purchases->approve($order, $creator);
        $this->assertSame(PurchaseOrderStatusEnum::Approved, $order->fresh()->status);
    }

    public function test_reject_stores_the_reason(): void
    {
        $order = $this->order(PurchaseOrderStatusEnum::PendingApproval);

        $this->purchases->reject($order, 'Too expensive');

        $this->assertSame(PurchaseOrderStatusEnum::Rejected, $order->fresh()->status);
        $this->assertSame('Too expensive', $order->fresh()->rejection_reason);
    }

    public function test_only_pending_orders_can_be_approved_or_rejected(): void
    {
        $order = $this->order(PurchaseOrderStatusEnum::Closed);

        $this->expectException(ValidationException::class);
        $this->purchases->reject($order, 'x');
    }

    public function test_cancel_works_for_pending_and_rejected_only(): void
    {
        $this->purchases->cancel($this->order(PurchaseOrderStatusEnum::PendingApproval));
        $this->purchases->cancel($this->order(PurchaseOrderStatusEnum::Rejected));
        $this->addToAssertionCount(1);

        $this->expectException(ValidationException::class);
        $this->purchases->cancel($this->order(PurchaseOrderStatusEnum::Approved));
    }

    public function test_close_cancels_when_nothing_was_received_and_closes_when_partially_received(): void
    {
        $untouched = $this->order(PurchaseOrderStatusEnum::Approved);
        $this->purchases->close($untouched, 'Supplier cannot deliver');
        $this->assertSame(PurchaseOrderStatusEnum::Cancelled, $untouched->fresh()->status);

        $partial = $this->order(PurchaseOrderStatusEnum::Partial);
        $partial->goodsReceipts()->create(['received_by' => User::factory()->create()->id, 'received_at' => now()]);
        $this->purchases->close($partial, 'Rest not coming');
        $this->assertSame(PurchaseOrderStatusEnum::Closed, $partial->fresh()->status);
    }
}
