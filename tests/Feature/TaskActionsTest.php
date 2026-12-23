<?php

namespace Tests\Feature;

use App\Actions\TaskActions;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\TaskSessionEndEnum;
use App\Enums\TaskStatusEnum;
use App\Models\JobType;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLabor;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class TaskActionsTest extends TestCase
{
    use BuildsServiceScenarios;

    private TaskActions $tasks;

    private ServiceOrder $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tasks = app(TaskActions::class);
        $this->order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
    }

    private function labor(): ServiceOrderLabor
    {
        return ServiceOrderLabor::factory()->create(['service_order_id' => $this->order->id]);
    }

    public function test_start_opens_a_session_and_marks_the_task_in_progress(): void
    {
        $labor = $this->labor();
        $mechanic = $this->order->serviceRequest->mechanic;

        $this->tasks->start($this->order, $mechanic, now(), ['labor_id' => $labor->id]);

        $this->assertSame(TaskStatusEnum::InProgress, $labor->fresh()->status);
        $this->assertDatabaseHas('service_order_task_sessions', ['service_order_labor_id' => $labor->id, 'user_id' => $mechanic->id, 'ended_at' => null]);
    }

    public function test_a_mechanic_works_on_one_task_at_a_time(): void
    {
        $first = $this->labor();
        $second = $this->labor();
        $mechanic = $this->order->serviceRequest->mechanic;

        $this->tasks->start($this->order, $mechanic, now()->subMinutes(10), ['labor_id' => $first->id]);
        $this->tasks->start($this->order, $mechanic, now(), ['labor_id' => $second->id]);

        $this->assertSame(TaskStatusEnum::Paused, $first->fresh()->status);
        $this->assertSame(TaskStatusEnum::InProgress, $second->fresh()->status);
        $this->assertSame(TaskSessionEndEnum::Paused, $first->sessions()->first()->end_kind);
    }

    public function test_taking_over_a_task_records_the_handoff(): void
    {
        $labor = $this->labor();
        $first = $this->order->serviceRequest->mechanic;
        $second = $this->userWithRole(RolesEnum::Mechanic);

        $this->tasks->start($this->order, $first, now()->subMinutes(10), ['labor_id' => $labor->id]);
        $this->tasks->start($this->order, $second, now(), ['labor_id' => $labor->id]);

        $this->assertSame(TaskSessionEndEnum::HandedOff, $labor->sessions()->where('user_id', $first->id)->first()->end_kind);
        $this->assertNull($labor->sessions()->where('user_id', $second->id)->first()->ended_at);
    }

    public function test_pause_requires_a_reason_and_closes_own_session(): void
    {
        $labor = $this->labor();
        $mechanic = $this->order->serviceRequest->mechanic;
        $this->tasks->start($this->order, $mechanic, now()->subMinutes(5), ['labor_id' => $labor->id]);

        try {
            $this->tasks->pause($this->order, $mechanic, now(), ['labor_id' => $labor->id]);
            $this->fail('La pausa exige un motivo.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->tasks->pause($this->order, $mechanic, now(), ['labor_id' => $labor->id, 'reason' => 'Lunch']);

        $this->assertSame(TaskStatusEnum::Paused, $labor->fresh()->status);
        $this->assertSame('Lunch', $labor->sessions()->first()->pause_reason);
    }

    public function test_complete_closes_every_open_session_and_marks_done(): void
    {
        $labor = $this->labor();
        $mechanic = $this->order->serviceRequest->mechanic;
        $this->tasks->start($this->order, $mechanic, now()->subMinutes(5), ['labor_id' => $labor->id]);

        $this->tasks->complete($this->order, $mechanic, now(), ['labor_id' => $labor->id]);

        $labor->refresh();
        $this->assertSame(TaskStatusEnum::Done, $labor->status);
        $this->assertSame($mechanic->id, $labor->completed_by_id);
        $this->assertSame(0, $labor->sessions()->whereNull('ended_at')->count());
    }

    public function test_done_task_cannot_be_restarted(): void
    {
        $labor = $this->labor();
        $mechanic = $this->order->serviceRequest->mechanic;
        $this->tasks->complete($this->order, $mechanic, now(), ['labor_id' => $labor->id]);

        $this->expectException(ValidationException::class);
        $this->tasks->start($this->order, $mechanic, now(), ['labor_id' => $labor->id]);
    }

    public function test_unknown_task_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->tasks->start($this->order, $this->order->serviceRequest->mechanic, now(), ['labor_id' => 999999]);
    }

    public function test_actions_require_an_order_in_progress(): void
    {
        $labor = $this->labor();
        $this->order->update(['status' => ServiceOrderStatusEnum::Paused]);

        $this->expectException(ValidationException::class);
        $this->tasks->start($this->order->fresh(), $this->order->serviceRequest->mechanic, now(), ['labor_id' => $labor->id]);
    }

    public function test_doer_must_be_an_active_mechanic_of_the_workshop(): void
    {
        $labor = $this->labor();
        $outsider = $this->userWithRole(RolesEnum::Mechanic);

        $this->expectException(ValidationException::class);
        $this->tasks->complete($this->order, $this->order->serviceRequest->mechanic, now(), ['labor_id' => $labor->id, 'mechanic_id' => $outsider->id]);
    }

    public function test_doer_from_the_workshop_is_assigned_to_the_order(): void
    {
        $labor = $this->labor();
        $colleague = $this->userWithRole(RolesEnum::Mechanic);
        $colleague->workshops()->attach($this->order->workshop_id);

        $this->tasks->complete($this->order, $this->order->serviceRequest->mechanic, now(), ['labor_id' => $labor->id, 'mechanic_id' => $colleague->id]);

        $this->assertSame($colleague->id, $labor->fresh()->completed_by_id);
        $this->assertTrue($this->order->assignedMechanics()->whereKey($colleague->id)->exists());
    }

    public function test_add_creates_a_task_and_adds_its_rate_and_minutes(): void
    {
        $this->order->update(['total_cost' => 100, 'estimated_minutes' => 60]);
        $jobType = JobType::factory()->create(['flat_rate' => 40, 'estimated_duration_minutes' => 30]);

        $this->tasks->add($this->order, $this->order->serviceRequest->mechanic, now(), ['job_type_id' => $jobType->id, 'note' => 'Extra']);

        $this->order->refresh();
        $this->assertSame('140.00', $this->order->total_cost);
        $this->assertSame(90, $this->order->estimated_minutes);
        $this->assertTrue($this->order->labors()->where('added_during_progress', true)->exists());
    }

    public function test_close_all_ends_open_sessions_with_the_given_kind(): void
    {
        $labor = $this->labor();
        $this->tasks->start($this->order, $this->order->serviceRequest->mechanic, Carbon::parse('2026-01-10 08:00'), ['labor_id' => $labor->id]);

        $this->tasks->closeAll($this->order, Carbon::parse('2026-01-10 09:00'), TaskSessionEndEnum::Paused, 'Order paused');

        $session = $labor->sessions()->first();
        $this->assertSame(TaskSessionEndEnum::Paused, $session->end_kind);
        $this->assertSame(60, $session->minutes());
        $this->assertSame(TaskStatusEnum::Paused, $labor->fresh()->status);
    }
}
