<?php

namespace Tests\Feature;

use App\Enums\OwnershipEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\AssetLoan;
use App\Models\Item;
use App\Models\LoanType;
use App\Models\PurchaseOrder;
use App\Models\Vehicle;
use Tests\Concerns\BuildsServiceScenarios;
use Tests\TestCase;

class FinanceReportTest extends TestCase
{
    use BuildsServiceScenarios;

    private function summary(string $month = '2026-02'): array
    {
        return $this->actingAsRole(RolesEnum::Approver)->get(route('finance.index', ['month' => $month]))->assertOk()->viewData('summary');
    }

    public function test_credit_batches_received_in_the_month_add_up_to_what_is_owed(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $layer = $this->addStockLayer($order, Item::factory()->create(), '10.000', '5.00');
        $purchase = $layer->batch->purchaseOrderLine->purchaseOrder;
        $purchase->update(['payment_terms' => PaymentTermsEnum::Credit]);
        $layer->batch->goodsReceipt->update(['received_at' => '2026-02-10 15:00:00']);

        $this->assertSame(50.0, $this->summary()['owed']);
        $this->assertSame(0.0, $this->summary('2026-03')['owed']);
    }

    public function test_cash_purchases_are_not_owed(): void
    {
        $order = $this->makeOrder(ServiceOrderStatusEnum::InProgress);
        $layer = $this->addStockLayer($order, Item::factory()->create(), '10.000', '5.00');
        $layer->batch->purchaseOrderLine->purchaseOrder->update(['payment_terms' => PaymentTermsEnum::Cash]);
        $layer->batch->goodsReceipt->update(['received_at' => '2026-02-10 15:00:00']);

        $this->assertSame(0.0, $this->summary()['owed']);
    }

    public function test_rentals_and_damage_charges_are_counted_in_their_month(): void
    {
        $rental = LoanType::factory()->create(['is_rental' => true]);
        AssetLoan::factory()->create(['loan_type_id' => $rental->id, 'rental_amount' => 400, 'out_on' => '2026-02-05', 'expected_return_on' => '2026-02-20', 'returned_on' => '2026-03-02', 'damage_amount' => 70]);

        $feb = $this->summary('2026-02');
        $mar = $this->summary('2026-03');

        $this->assertSame(400.0, $feb['rentals']);
        $this->assertSame(0.0, $feb['damages']);
        $this->assertSame(0.0, $mar['rentals']);
        $this->assertSame(70.0, $mar['damages']);
    }

    public function test_only_closed_orders_of_external_equipment_are_charged(): void
    {
        $external = Vehicle::factory()->create(['ownership' => OwnershipEnum::External]);
        $charged = $this->makeOrder(ServiceOrderStatusEnum::Closed, ['finished_at' => '2026-02-10 15:00:00', 'total_cost' => 120]);
        $charged->serviceRequest->update(['vehicle_id' => $external->id]);
        $internal = $this->makeOrder(ServiceOrderStatusEnum::Closed, ['finished_at' => '2026-02-10 15:00:00', 'total_cost' => 900]);
        $internal->serviceRequest->vehicle->update(['ownership' => OwnershipEnum::Internal]);
        $open = $this->makeOrder(ServiceOrderStatusEnum::InProgress, ['total_cost' => 500]);
        $open->serviceRequest->update(['vehicle_id' => Vehicle::factory()->create(['ownership' => OwnershipEnum::External])->id]);

        $this->assertSame(120.0, $this->summary()['maintenance']);
    }

    public function test_invalid_month_falls_back_to_the_current_one_and_permission_is_required(): void
    {
        $this->actingAsRole(RolesEnum::Approver)->get(route('finance.index', ['month' => 'garbage']))->assertOk()
            ->assertViewHas('month', fn ($month) => $month->format('Y-m') === now()->format('Y-m'));
        $this->actingAsRole(RolesEnum::Mechanic)->get(route('finance.index'))->assertForbidden();
    }
}
