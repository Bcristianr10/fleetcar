<?php

namespace App\Models;

use Database\Factories\GoodsReceiptAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto o archivo de una factura o comprobante de la recepción; una recepción puede tener varios. */
#[Fillable(['goods_receipt_id', 'file_url', 'disk', 'original_name'])]
class GoodsReceiptAttachment extends Model
{
    /** @use HasFactory<GoodsReceiptAttachmentFactory> */
    use HasFactory;

    public $timestamps = false;

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'goods_receipt_id');
    }
}
