<?php

namespace Tests\Feature;

use App\Actions\AssetLinkActions;
use App\Enums\AssetCategoryEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\ServiceRequest;
use App\Models\Vehicle;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssetLinkActionsTest extends TestCase
{
    private AssetLinkActions $links;

    protected function setUp(): void
    {
        parent::setUp();

        $this->links = app(AssetLinkActions::class);
    }

    private function generator(): Vehicle
    {
        return Vehicle::factory()->create(['category' => AssetCategoryEnum::Generator]);
    }

    private function chassis(): Vehicle
    {
        return Vehicle::factory()->create(['category' => AssetCategoryEnum::Chassis]);
    }

    public function test_attach_mounts_the_generator_on_the_chassis_and_logs_it(): void
    {
        [$generator, $chassis] = [$this->generator(), $this->chassis()];

        $this->links->attach($generator, $chassis);

        $this->assertSame($chassis->id, $generator->fresh()->mounted_on_id);
        $this->assertDatabaseHas('activity_logs', ['entity_id' => $generator->id]);
    }

    public function test_detach_frees_the_generator(): void
    {
        [$generator, $chassis] = [$this->generator(), $this->chassis()];
        $this->links->attach($generator, $chassis);

        $this->links->detach($generator->fresh(), $chassis);

        $this->assertNull($generator->fresh()->mounted_on_id);
    }

    public function test_only_a_generator_and_a_chassis_can_be_paired(): void
    {
        $this->expectException(ValidationException::class);
        $this->links->attach($this->chassis(), $this->generator());
    }

    public function test_a_mounted_generator_or_a_loaded_chassis_cannot_be_attached_again(): void
    {
        [$generator, $chassis] = [$this->generator(), $this->chassis()];
        $this->links->attach($generator, $chassis);

        foreach ([[$generator->fresh(), $this->chassis()], [$this->generator(), $chassis]] as [$g, $c]) {
            try {
                $this->links->attach($g, $c);
                $this->fail('El par ya estaba ocupado.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_cannot_detach_a_pair_that_is_not_associated(): void
    {
        $this->expectException(ValidationException::class);
        $this->links->detach($this->generator(), $this->chassis());
    }

    public function test_order_pair_accepts_either_order_and_requires_a_counterpart(): void
    {
        [$generator, $chassis] = [$this->generator(), $this->chassis()];

        $this->assertSame([$generator->id, $chassis->id], array_map(fn (Vehicle $v) => $v->id, $this->links->orderPair($chassis, $generator)));
        $this->assertSame([$generator->id, $chassis->id], array_map(fn (Vehicle $v) => $v->id, $this->links->orderPair($generator, $chassis)));

        $this->expectException(ValidationException::class);
        $this->links->orderPair($generator, null);
    }

    public function test_apply_runs_the_link_requested_by_the_order_only_for_link_types(): void
    {
        [$generator, $chassis] = [$this->generator(), $this->chassis()];
        $attach = ServiceRequest::factory()->create(['vehicle_id' => $generator->id, 'linked_vehicle_id' => $chassis->id, 'type' => ServiceRequestTypeEnum::Attach]);
        $other = ServiceRequest::factory()->create(['vehicle_id' => $generator->id, 'type' => ServiceRequestTypeEnum::Corrective]);

        $this->links->apply($other);
        $this->assertNull($generator->fresh()->mounted_on_id);

        $this->links->apply($attach);
        $this->assertSame($chassis->id, $generator->fresh()->mounted_on_id);

        $detach = ServiceRequest::factory()->create(['vehicle_id' => $generator->id, 'linked_vehicle_id' => $chassis->id, 'type' => ServiceRequestTypeEnum::Detach]);
        $this->links->apply($detach->fresh());
        $this->assertNull($generator->fresh()->mounted_on_id);
    }

    public function test_assign_replaces_the_current_association(): void
    {
        [$generator, $first, $second] = [$this->generator(), $this->chassis(), $this->chassis()];
        $this->links->attach($generator, $first);

        $this->links->assign($generator->fresh(), $second->id, 'mounted_on_id');
        $this->assertSame($second->id, $generator->fresh()->mounted_on_id);

        $this->links->assign($generator->fresh(), null, 'mounted_on_id');
        $this->assertNull($generator->fresh()->mounted_on_id);
    }

    public function test_assign_rejects_other_categories(): void
    {
        $this->expectException(ValidationException::class);
        $this->links->assign(Vehicle::factory()->create(['category' => AssetCategoryEnum::Light]), $this->chassis()->id, 'mounted_on_id');
    }
}
