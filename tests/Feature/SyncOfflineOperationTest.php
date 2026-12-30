<?php

namespace Tests\Feature;

use App\Actions\SyncOfflineOperation;
use App\Enums\AlertTypeEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\OfflineOperation;
use App\Models\ServiceOrder;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class SyncOfflineOperationTest extends TestCase
{
    use BuildsServiceScenarios;

    private SyncOfflineOperation $sync;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sync = app(SyncOfflineOperation::class);
        $this->setting('checklist_required', '0');
    }

    private function openOrder(ServiceOrderStatusEnum $status = ServiceOrderStatusEnum::Open): ServiceOrder
    {
        return $this->makeOrder($status, ['uuid' => (string) Str::uuid()]);
    }

    /** @return array{uuid: string, type: string, payload: array<string, mixed>, device_date: string} */
    private function operation(string $type, ServiceOrder $order, array $payload = [], ?string $uuid = null): array
    {
        return [
            'uuid' => $uuid ?? (string) Str::uuid(),
            'type' => $type,
            'payload' => ['order_uuid' => $order->uuid, ...$payload],
            'device_date' => now()->subMinute()->toIso8601String(),
        ];
    }

    public function test_start_operation_is_applied_and_records_a_location_event(): void
    {
        $order = $this->openOrder();
        $mechanic = $order->serviceRequest->mechanic;

        $result = $this->sync->handle($this->operation('start_service', $order), $mechanic);

        $this->assertSame(OfflineOperationStatusEnum::Applied, $result->status);
        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
        $this->assertSame(1, $order->locationEvents()->count());
    }

    public function test_the_same_uuid_is_applied_only_once(): void
    {
        $order = $this->openOrder();
        $mechanic = $order->serviceRequest->mechanic;
        $data = $this->operation('start_service', $order);

        $this->sync->handle($data, $mechanic);
        $startedAt = $order->fresh()->started_at;
        $again = $this->sync->handle($data, $mechanic);

        $this->assertSame(OfflineOperationStatusEnum::Applied, $again->status);
        $this->assertSame(1, OfflineOperation::count());
        $this->assertSame(1, $order->locationEvents()->count());
        $this->assertTrue($startedAt->equalTo($order->fresh()->started_at));
    }

    public function test_a_uuid_owned_by_another_user_is_forbidden(): void
    {
        $order = $this->openOrder();
        $data = $this->operation('start_service', $order);
        $this->sync->handle($data, $order->serviceRequest->mechanic);

        try {
            $this->sync->handle($data, $this->userWithRole(RolesEnum::Mechanic));
            $this->fail('Un uuid ajeno debe rechazarse.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_invalid_state_becomes_a_conflict_and_raises_an_alert(): void
    {
        $order = $this->openOrder(ServiceOrderStatusEnum::InProgress);

        $result = $this->sync->handle($this->operation('start_service', $order), $order->serviceRequest->mechanic);

        $this->assertSame(OfflineOperationStatusEnum::Conflict, $result->status);
        $this->assertNotNull($result->details);
        $this->assertDatabaseHas('alerts', ['entity' => 'offline_operations', 'entity_id' => $result->id]);
        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
    }

    public function test_a_conflict_does_not_leave_partial_changes(): void
    {
        $order = $this->openOrder(ServiceOrderStatusEnum::InProgress);

        $this->sync->handle($this->operation('pause_service', $order, ['reason' => '']), $order->serviceRequest->mechanic);

        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
        $this->assertSame(0, $order->pauses()->count());
    }

    public function test_an_order_of_another_mechanic_is_not_found_and_conflicts(): void
    {
        $order = $this->openOrder();

        $result = $this->sync->handle($this->operation('start_service', $order), $this->userWithRole(RolesEnum::Mechanic));

        $this->assertSame(OfflineOperationStatusEnum::Conflict, $result->status);
        $this->assertSame(ServiceOrderStatusEnum::Open, $order->fresh()->status);
    }

    public function test_an_assigned_mechanic_can_operate_the_order(): void
    {
        $order = $this->openOrder();
        $colleague = $this->userWithRole(RolesEnum::Mechanic);
        $order->assignedMechanics()->attach($colleague->id, ['assigned_by_id' => $colleague->id, 'assigned_at' => now()]);

        $result = $this->sync->handle($this->operation('start_service', $order), $colleague);

        $this->assertSame(OfflineOperationStatusEnum::Applied, $result->status);
    }

    public function test_operation_with_a_reading_also_records_the_odometer(): void
    {
        $order = $this->openOrder();
        $vehicle = $order->serviceRequest->vehicle;
        $vehicle->update(['current_km' => 1000]);

        $this->sync->handle($this->operation('start_service', $order, ['vehicle_id' => $vehicle->id, 'km' => 1200]), $order->serviceRequest->mechanic);

        $this->assertSame(1200, $vehicle->fresh()->current_km);
        $this->assertSame(1, $vehicle->odometerReadings()->count());
    }

    public function test_accepting_a_conflict_retries_it_and_discarding_rejects_it(): void
    {
        $order = $this->openOrder(ServiceOrderStatusEnum::InProgress);
        $mechanic = $order->serviceRequest->mechanic;
        $conflict = $this->sync->handle($this->operation('pause_service', $order, ['reason' => '']), $mechanic);

        $discarded = $this->sync->handle($this->operation('pause_service', $order, ['reason' => '']), $mechanic);
        $this->sync->resolve($discarded, false);
        $this->assertSame(OfflineOperationStatusEnum::Rejected, $discarded->fresh()->status);

        $conflict->update(['payload' => [...$conflict->payload, 'reason' => 'Waiting']]);
        $this->sync->resolve($conflict, true);
        $this->assertSame(OfflineOperationStatusEnum::Applied, $conflict->fresh()->status);
        $this->assertSame(ServiceOrderStatusEnum::Paused, $order->fresh()->status);
        $this->assertSame(2, \App\Models\Alert::whereHas('alertType', fn ($query) => $query->where('code', AlertTypeEnum::SyncResolved->value))->count());
    }

    public function test_only_conflicts_can_be_resolved(): void
    {
        $operation = OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Applied]);

        try {
            $this->sync->resolve($operation, true);
            $this->fail('Solo los conflictos se resuelven.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
    }
}
