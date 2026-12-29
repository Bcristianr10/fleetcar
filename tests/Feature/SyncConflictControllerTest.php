<?php

namespace Tests\Feature;

use App\Enums\OfflineOperationStatusEnum;
use App\Enums\RolesEnum;
use App\Models\OfflineOperation;
use Tests\TestCase;

class SyncConflictControllerTest extends TestCase
{
    public function test_office_sees_only_conflicts(): void
    {
        OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Conflict]);
        OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Applied]);

        $this->actingAsRole(RolesEnum::Office)->get(route('sync-conflicts.index'))->assertOk()->assertViewHas('operations', fn ($operations) => $operations->count() === 1);
    }

    public function test_discard_rejects_the_operation(): void
    {
        $operation = OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Conflict]);

        $this->actingAsRole(RolesEnum::Office)->post(route('sync-conflicts.discard', $operation))->assertRedirect(route('sync-conflicts.index'));

        $this->assertSame(OfflineOperationStatusEnum::Rejected, $operation->fresh()->status);
    }

    public function test_resolving_a_non_conflict_returns_409(): void
    {
        $operation = OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Applied]);

        $this->actingAsRole(RolesEnum::Office)->post(route('sync-conflicts.accept', $operation))->assertStatus(409);
    }

    public function test_mechanics_cannot_resolve_conflicts(): void
    {
        $operation = OfflineOperation::factory()->create(['status' => OfflineOperationStatusEnum::Conflict]);

        $this->actingAsRole(RolesEnum::Mechanic)->post(route('sync-conflicts.discard', $operation))->assertForbidden();
    }
}
