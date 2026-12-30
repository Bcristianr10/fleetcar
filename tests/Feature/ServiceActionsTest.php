<?php

namespace Tests\Feature;

use App\Actions\ServiceActions;
use App\Enums\ExpenseStatusEnum;
use App\Enums\ReviewDecisionEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\TaskStatusEnum;
use App\Models\Item;
use App\Models\ServiceOrderLabor;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class ServiceActionsTest extends TestCase
{
    use BuildsServiceScenarios;

    private ServiceActions $actions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actions = app(ServiceActions::class);
        $this->setting('checklist_required', '0');
    }

    public function test_start_moves_open_order_to_in_progress(): void
    {
        $order = $this->makeOrder();
        $at = Carbon::parse('2026-01-10 08:00');

        $this->actions->start($order, $at);

        $order->refresh();
        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->status);
        $this->assertTrue($order->started_at->equalTo($at));
    }

    public function test_start_is_rejected_when_order_is_not_open(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->start($order, now());
    }

    public function test_pause_and_resume_keep_a_pause_record(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->actions->pause($order, Carbon::parse('2026-01-10 09:00'), ['reason' => 'Waiting for parts']);
        $this->assertSame(ServiceOrderStatusEnum::Paused, $order->fresh()->status);
        $this->assertDatabaseHas('pauses', ['service_order_id' => $order->id, 'reason' => 'Waiting for parts', 'finished_at' => null]);

        $this->actions->resume($order->fresh(), Carbon::parse('2026-01-10 10:00'));
        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
        $this->assertNotNull($order->pauses()->first()->finished_at);
    }

    public function test_pause_requires_a_reason(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->pause($order, now(), []);
    }

    public function test_resume_requires_paused_order(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->resume($order, now());
    }

    public function test_finish_requires_every_task_done(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        ServiceOrderLabor::factory()->create(['service_order_id' => $order->id]);

        $this->expectException(ValidationException::class);
        $this->actions->finish($order, now());
    }

    public function test_finish_computes_net_minutes_and_labor_cost_excluding_pauses(): void
    {
        $start = Carbon::parse('2026-01-10 08:00');
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['started_at' => $start]);
        ServiceOrderLabor::factory()->create(['service_order_id' => $order->id, 'status' => TaskStatusEnum::Done]);
        $order->pauses()->create(['reason' => 'Lunch', 'started_at' => $start->copy()->addHour(), 'finished_at' => $start->copy()->addMinutes(90)]);

        $this->actions->finish($order, $start->copy()->addHours(3));

        $order->refresh();
        $this->assertSame(150, $order->net_minutes);
        $this->assertSame('60.00', $order->hourly_cost_applied);
        $this->assertEquals(150.0, (float) $order->internal_labor_cost);
        $this->assertNotNull($order->finished_at);
    }

    public function test_finish_cannot_happen_before_start(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['started_at' => Carbon::parse('2026-01-10 08:00')]);

        $this->expectException(ValidationException::class);
        $this->actions->finish($order, Carbon::parse('2026-01-10 07:00'));
    }

    public function test_issue_material_consumes_oldest_layer_first_with_its_own_cost(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $old = $this->addStockLayer($order, $item, '5.000', '10.00');
        $new = $this->addStockLayer($order, $item, '10.000', '20.00');

        $this->actions->issueMaterial($order, now(), ['item_id' => $item->id, 'quantity' => 8]);

        $this->assertSame('0.000', $old->fresh()->available_quantity);
        $this->assertSame('7.000', $new->fresh()->available_quantity);
        $this->assertDatabaseCount('material_issue_lines', 2);
        // 5 x 10 + 3 x 20
        $this->assertSame('110.00', $order->fresh()->total_cost);
    }

    public function test_issue_material_can_leave_stock_negative(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $layer = $this->addStockLayer($order, $item, '2.000', '10.00');

        $this->actions->issueMaterial($order, now(), ['item_id' => $item->id, 'quantity' => 5]);

        $this->assertSame('-3.000', $layer->fresh()->available_quantity);
        $this->assertSame('50.00', $order->fresh()->total_cost);
    }

    public function test_issue_material_fails_without_stock_in_the_workshop(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->issueMaterial($order, now(), ['item_id' => Item::factory()->create()->id, 'quantity' => 1]);
    }

    public function test_issue_material_validates_quantity(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $item = Item::factory()->create();
        $this->addStockLayer($order, $item, '5.000', '10.00');

        $this->expectException(ValidationException::class);
        $this->actions->issueMaterial($order, now(), ['item_id' => $item->id, 'quantity' => 0]);
    }

    public function test_closed_order_rejects_material_expenses_and_parts(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::Closed);
        $item = Item::factory()->create();
        $this->addStockLayer($order, $item, '5.000', '10.00');
        $mechanic = $order->serviceRequest->mechanic;

        foreach ([
            fn () => $this->actions->issueMaterial($order, now(), ['item_id' => $item->id, 'quantity' => 1]),
            fn () => $this->actions->registerExpense($order, $mechanic, now(), ['description' => 'Crane', 'amount' => 10]),
            fn () => $this->actions->registerCustomerPart($order, $mechanic, now(), ['part_description' => 'Filter', 'part_quantity' => 1]),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Una orden cerrada no debe admitir cambios.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_expense_below_threshold_is_approved_and_added_to_cost(): void
    {
        $this->setting('expense_approval_amount', '100');
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['total_cost' => 50]);

        $this->actions->registerExpense($order, $order->serviceRequest->mechanic, now(), ['description' => 'Crane', 'amount' => 40]);

        $this->assertSame('90.00', $order->fresh()->total_cost);
        $this->assertSame(ExpenseStatusEnum::Approved, $order->externalExpenses()->first()->status);
    }

    public function test_expense_from_threshold_is_pending_and_does_not_add_cost(): void
    {
        $this->setting('expense_approval_amount', '100');
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['total_cost' => 50]);

        $this->actions->registerExpense($order, $order->serviceRequest->mechanic, now(), ['description' => 'Crane', 'amount' => 100]);

        $this->assertSame('50.00', $order->fresh()->total_cost);
        $this->assertSame(ExpenseStatusEnum::Pending, $order->externalExpenses()->first()->status);
        $this->assertDatabaseHas('alerts', ['entity' => 'service_order_external_expenses']);
    }

    public function test_customer_part_does_not_touch_stock_or_cost(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['total_cost' => 25]);

        $this->actions->registerCustomerPart($order, $order->serviceRequest->mechanic, now(), ['part_description' => 'Filter', 'part_quantity' => 2]);

        $this->assertSame('25.00', $order->fresh()->total_cost);
        $this->assertDatabaseHas('service_order_customer_parts', ['service_order_id' => $order->id, 'description' => 'Filter']);
    }

    public function test_close_requires_finished_work(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->close($order, now());
    }

    public function test_return_for_rework_pauses_the_order_and_records_the_review(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::PendingApproval, ['finished_at' => now()->subHour(), 'submitted_at' => now()]);
        $supervisor = $this->userWithRole(RolesEnum::Approver);

        $this->actions->returnForRework($order, $supervisor, now(), 'Missing photo');

        $order->refresh();
        $this->assertSame(ServiceOrderStatusEnum::Paused, $order->status);
        $this->assertNull($order->finished_at);
        $this->assertSame(ReviewDecisionEnum::Returned, $order->reviews()->first()->decision);
    }

    public function test_approve_closes_the_order_and_records_the_review(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::PendingApproval, ['finished_at' => now()->subHour()]);
        $supervisor = $this->userWithRole(RolesEnum::Approver);

        $this->actions->approve($order, $supervisor, now(), 'Well done');

        $order->refresh();
        $this->assertSame(ServiceOrderStatusEnum::Closed, $order->status);
        $this->assertSame($supervisor->id, $order->approved_by_id);
        $this->assertSame(ReviewDecisionEnum::Approved, $order->reviews()->first()->decision);
    }

    public function test_approve_requires_pending_approval(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);

        $this->expectException(ValidationException::class);
        $this->actions->approve($order, $this->userWithRole(RolesEnum::Approver), now());
    }
}
