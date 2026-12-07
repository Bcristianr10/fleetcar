<?php

namespace App\Models;

use Database\Factories\ItemSupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Fillable(['supplier_id', 'item_id'])]
class ItemSupplier extends Pivot
{
    /** @use HasFactory<ItemSupplierFactory> */
    use HasFactory;

    protected $table = 'item_supplier';

    public $timestamps = false;

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
