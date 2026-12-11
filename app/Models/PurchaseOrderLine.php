<?php

namespace App\Models;

use App\Enums\PartDestinationEnum;
use Database\Factories\PurchaseOrderLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['purchase_order_id', 'item_id', 'ordered_quantity', 'estimated_cost', 'destination', 'vehicle_id'])]
class PurchaseOrderLine extends Model
{
    /** @use HasFactory<PurchaseOrderLineFactory> */
    use HasFactory;

    protected $table = 'purchase_order_lines';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'ordered_quantity' => 'decimal:3',
            'estimated_cost' => 'decimal:2',
            'destination' => PartDestinationEnum::class,
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class, 'purchase_order_line_id');
    }

    public function receivedQuantity(): string
    {
        return $this->batches->reduce(fn (string $total, Batch $batch): string => bcadd($total, $batch->received_quantity, 3), '0.000');
    }
}
