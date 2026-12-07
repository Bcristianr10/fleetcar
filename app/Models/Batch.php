<?php

namespace App\Models;

use Database\Factories\BatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['goods_receipt_id', 'purchase_order_line_id', 'received_quantity', 'actual_unit_cost', 'manufactured_on', 'expires_on'])]
class Batch extends Model
{
    /** @use HasFactory<BatchFactory> */
    use HasFactory;

    protected $table = 'batches';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'received_quantity' => 'decimal:3',
            'actual_unit_cost' => 'decimal:2',
            'manufactured_on' => 'date',
            'expires_on' => 'date',
        ];
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }

    public function purchaseOrderLine(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderLine::class, 'purchase_order_line_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'batch_id');
    }

    public function stockTransferLines(): HasMany
    {
        return $this->hasMany(StockTransferLine::class, 'batch_id');
    }

    public function materialIssueLines(): HasMany
    {
        return $this->hasMany(MaterialIssueLine::class, 'batch_id');
    }
}
