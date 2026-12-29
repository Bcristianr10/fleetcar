<?php

namespace Tests\Concerns;

use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Models\Batch;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\Stock;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vehicle;

trait BuildsServiceScenarios
{
    /**
     * Orden con su solicitud, equipo y mecánico principal.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function makeOrder(ServiceOrderStatusEnum $status = ServiceOrderStatusEnum::Open, array $attributes = [], ?User $mechanic = null): ServiceOrder
    {
        $mechanic ??= $this->userWithRole(RolesEnum::Mechanic, ['hourly_cost' => 60]);
        $vehicle = Vehicle::factory()->create();
        $request = ServiceRequest::factory()->create(['vehicle_id' => $vehicle->id, 'mechanic_id' => $mechanic->id, 'type' => ServiceRequestTypeEnum::Corrective]);

        return ServiceOrder::factory()->create([
            'service_request_id' => $request->id,
            'company_id' => $vehicle->company_id,
            'status' => $status,
            'started_at' => in_array($status, [ServiceOrderStatusEnum::Open], true) ? null : now()->subHours(3),
            ...$attributes,
        ]);
    }

    /**
     * Capa de entrada (lote + stock) del repuesto en el taller y la empresa de la orden.
     */
    protected function addStockLayer(ServiceOrder $order, Item $item, string $quantity, string $unitCost): Stock
    {
        $purchase = PurchaseOrder::factory()->create(['company_id' => $order->company_id, 'workshop_id' => $order->workshop_id]);
        $receipt = GoodsReceipt::factory()->create(['purchase_order_id' => $purchase->id]);
        $line = PurchaseOrderLine::factory()->create(['purchase_order_id' => $purchase->id, 'item_id' => $item->id]);
        $batch = Batch::factory()->create([
            'goods_receipt_id' => $receipt->id,
            'purchase_order_line_id' => $line->id,
            'received_quantity' => $quantity,
            'actual_unit_cost' => $unitCost,
        ]);

        return Stock::factory()->create([
            'batch_id' => $batch->id,
            'workshop_id' => $order->workshop_id,
            'company_id' => $order->company_id,
            'available_quantity' => $quantity,
        ]);
    }

    protected function setting(string $key, string $value): void
    {
        SystemSetting::updateOrCreate(['key' => $key], ['value' => $value, 'description' => $key]);
    }
}
