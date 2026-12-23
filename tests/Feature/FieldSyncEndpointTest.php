<?php

namespace Tests\Feature;

use App\Enums\OfflineOperationStatusEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class FieldSyncEndpointTest extends TestCase
{
    use BuildsServiceScenarios;

    private function payload(string $uuid, string $orderUuid, array $overrides = []): array
    {
        return ['operations' => [[
            'uuid' => $uuid,
            'type' => 'start_service',
            'payload' => ['order_uuid' => $orderUuid],
            'device_date' => now()->subMinute()->toIso8601String(),
            ...$overrides,
        ]]];
    }

    public function test_mechanic_syncs_operations_and_receives_per_operation_results(): void
    {
        $this->setting('checklist_required', '0');
        $order = $this->makeOrder(attributes: ['uuid' => (string) Str::uuid()]);
        $uuid = (string) Str::uuid();

        $this->actingAs($order->serviceRequest->mechanic)->postJson(route('field.sync'), $this->payload($uuid, $order->uuid))
            ->assertOk()
            ->assertJsonPath('results.0.uuid', $uuid)
            ->assertJsonPath('results.0.status', OfflineOperationStatusEnum::Applied->value);

        $this->assertSame(ServiceOrderStatusEnum::InProgress, $order->fresh()->status);
    }

    public function test_foreign_uuid_is_rejected_without_stopping_the_batch(): void
    {
        $this->setting('checklist_required', '0');
        $order = $this->makeOrder(attributes: ['uuid' => (string) Str::uuid()]);
        $uuid = (string) Str::uuid();
        $this->actingAs($order->serviceRequest->mechanic)->postJson(route('field.sync'), $this->payload($uuid, $order->uuid))->assertOk();

        $this->actingAs($this->userWithRole(RolesEnum::Mechanic))->postJson(route('field.sync'), $this->payload($uuid, $order->uuid))
            ->assertOk()
            ->assertJsonPath('results.0.status', OfflineOperationStatusEnum::Rejected->value);
    }

    public function test_payload_is_validated(): void
    {
        $mechanic = $this->userWithRole(RolesEnum::Mechanic);

        $this->actingAs($mechanic)->postJson(route('field.sync'), [])->assertJsonValidationErrors('operations');
        $this->actingAs($mechanic)->postJson(route('field.sync'), $this->payload('not-a-uuid', 'x'))->assertJsonValidationErrors('operations.0.uuid');
        $this->actingAs($mechanic)->postJson(route('field.sync'), $this->payload((string) Str::uuid(), 'x', ['type' => 'hack']))->assertJsonValidationErrors('operations.0.type');
        $this->actingAs($mechanic)->postJson(route('field.sync'), $this->payload((string) Str::uuid(), 'x', ['device_date' => now()->addHour()->toIso8601String()]))->assertJsonValidationErrors('operations.0.device_date');
    }

    public function test_users_without_the_execution_permission_cannot_sync(): void
    {
        $this->actingAsRole(RolesEnum::Approver)->postJson(route('field.sync'), $this->payload((string) Str::uuid(), 'x'))->assertForbidden();
    }

    public function test_guests_cannot_sync(): void
    {
        $this->postJson(route('field.sync'), [])->assertUnauthorized();
    }
}
