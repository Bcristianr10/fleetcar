<?php

namespace App\Models;

use Database\Factories\GoodsReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['purchase_order_id', 'received_by', 'received_at', 'reference', 'invoice_date'])]
class GoodsReceipt extends Model
{
    /** @use HasFactory<GoodsReceiptFactory> */
    use HasFactory;

    protected $table = 'goods_receipts';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
            'invoice_date' => 'date',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(GoodsReceiptAttachment::class, 'goods_receipt_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class, 'goods_receipt_id');
    }
}
