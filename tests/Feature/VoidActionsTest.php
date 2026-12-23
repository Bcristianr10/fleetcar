<?php

namespace Tests\Feature;

use App\Actions\VoidActions;
use App\Enums\ExpenseStatusEnum;
use App\Enums\RolesEnum;
use App\Enums\ReturnConditionEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\VoidStatusEnum;
use App\Models\Item;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderExternalExpense;
use App\Models\ServiceOrderVoid;
use App\Models\Stock;
use App\Actions\ServiceActions;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class VoidActionsTest extends TestCase
{
    use BuildsServiceScenarios;

    private VoidActions $voids;

    protected function setUp(): void
    {
        parent::setUp();

        $this->voids = app(VoidActions::class);
    }

    /** @return array{ServiceOrder, Stock} */
    private function orderWithIssuedMaterial(): array
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $layer = $this->addStockLayer($order, $item, '10.000', '10.00');
        app(ServiceActions::class)->issueMaterial($order, now(), ['item_id' => $item->id, 'quantity' => 4]);

        return [$order->fresh(), $layer];
    }

    public function test_mechanic_can_request_a_void_once(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $mechanic = $order->serviceRequest->mechanic;

        $this->voids->request($order, $mechanic, now(), ['reason' => 'Wrong vehicle']);

        $this->assertDatabaseHas('service_order_voids', ['service_order_id' => $order->id, 'status' => VoidStatusEnum::Requested->value]);

        $this->expectException(ValidationException::class);
        $this->voids->request($order, $mechanic, now(), ['reason' => 'Again']);
    }

    public function test_void_request_needs_a_reason_and_a_non_final_order(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        try {
            $this->voids->request($order, $order->serviceRequest->mechanic, now(), []);
            $this->fail('El motivo es obligatorio.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        foreach ([ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided] as $status) {
            $final = $this->makeOrder($status);

            try {
                $this->voids->request($final, $final->serviceRequest->mechanic, now(), ['reason' => 'x']);
                $this->fail('Una orden final no se anula.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_reject_resolves_the_request_without_voiding_the_order(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id, 'requested_by_id' => $order->serviceRequest->mechanic_id]);
        $approver = $this->userWithRole(RolesEnum::Approver);

        $this->voids->reject($void, $approver, 'Keep working');

        $void->refresh();
        $this->assertSame(VoidStatusEnum::Rejected, $void->status);
        $this->assertSame('Keep working', $void->rejection_reason);
        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
    }

    public function test_an_already_resolved_request_cannot_be_resolved_again(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id, 'status' => VoidStatusEnum::Rejected]);

        $this->expectException(HttpException::class);
        $this->voids->reject($void, $this->userWithRole(RolesEnum::Approver), 'Late');
    }

    public function test_authorize_voids_the_order_closes_pauses_and_rejects_pending_expenses(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::Paused);
        $order->pauses()->create(['reason' => 'Waiting', 'started_at' => now()->subHour()]);
        $expense = ServiceOrderExternalExpense::factory()->create(['service_order_id' => $order->id, 'status' => ExpenseStatusEnum::Pending]);
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id, 'requested_by_id' => $order->serviceRequest->mechanic_id]);
        $approver = $this->userWithRole(RolesEnum::Approver);

        $this->voids->authorize($void, $approver, []);

        $this->assertSame(ServiceOrderStatusEnum::Voided, $order->fresh()->status);
        $this->assertSame(VoidStatusEnum::Authorized, $void->fresh()->status);
        $this->assertNotNull($order->pauses()->first()->finished_at);
        $this->assertSame(ExpenseStatusEnum::Rejected, $expense->fresh()->status);
    }

    public function test_authorize_requires_a_destination_for_every_pending_material(): void
    {
        [$order] = $this->orderWithIssuedMaterial();
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id]);

        $this->expectException(ValidationException::class);
        $this->voids->authorize($void, $this->userWithRole(RolesEnum::Approver), []);
    }

    public function test_authorize_returns_good_material_to_stock_and_discounts_its_cost(): void
    {
        [$order, $layer] = $this->orderWithIssuedMaterial();
        $line = $this->voids->outstanding($order)->first();
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id]);

        $this->voids->authorize($void, $this->userWithRole(RolesEnum::Approver), [$line->id => ReturnConditionEnum::Good->value]);

        $this->assertSame('10.000', $layer->fresh()->available_quantity);
        $this->assertSame('0.00', $order->fresh()->total_cost);
        $this->assertSame(ServiceOrderStatusEnum::Voided, $order->fresh()->status);
    }

    public function test_damaged_material_does_not_go_back_to_stock(): void
    {
        [$order, $layer] = $this->orderWithIssuedMaterial();
        $line = $this->voids->outstanding($order)->first();
        $void = ServiceOrderVoid::factory()->create(['service_order_id' => $order->id]);

        $this->voids->authorize($void, $this->userWithRole(RolesEnum::Approver), [$line->id => ReturnConditionEnum::Damaged->value]);

        $this->assertSame('6.000', $layer->fresh()->available_quantity);
        $this->assertSame(0, $this->voids->outstanding($order)->count());
    }

    public function test_mechanic_partial_return_restores_stock_and_cost(): void
    {
        [$order, $layer] = $this->orderWithIssuedMaterial();
        $line = $this->voids->outstanding($order)->first();

        $this->voids->returnMaterial($order, $order->serviceRequest->mechanic, now(), [
            'line_id' => $line->id, 'quantity' => 1, 'condition' => ReturnConditionEnum::Good->value, 'reason' => 'Not needed',
        ]);

        $this->assertSame('7.000', $layer->fresh()->available_quantity);
        $this->assertSame('30.00', $order->fresh()->total_cost);
        $this->assertSame('3.000', $this->voids->outstanding($order)->first()->outstanding);
    }

    public function test_cannot_return_more_than_was_issued(): void
    {
        [$order] = $this->orderWithIssuedMaterial();
        $line = $this->voids->outstanding($order)->first();

        $this->expectException(ValidationException::class);
        $this->voids->returnMaterial($order, $order->serviceRequest->mechanic, now(), [
            'line_id' => $line->id, 'quantity' => 5, 'condition' => ReturnConditionEnum::Good->value, 'reason' => 'Too much',
        ]);
    }

    public function test_cannot_return_material_on_a_closed_order(): void
    {
        [$order] = $this->orderWithIssuedMaterial();
        $line = $this->voids->outstanding($order)->first();
        $order->update(['status' => ServiceOrderStatusEnum::Closed]);

        $this->expectException(ValidationException::class);
        $this->voids->returnMaterial($order->fresh(), $order->serviceRequest->mechanic, now(), [
            'line_id' => $line->id, 'quantity' => 1, 'condition' => ReturnConditionEnum::Good->value, 'reason' => 'Late',
        ]);
    }
}
