<?php

namespace App\Models;

use App\Enums\PaymentTermsEnum;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active', 'payment_terms'])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use HasFactory;

    protected $table = 'suppliers';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'payment_terms' => PaymentTermsEnum::class,
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_supplier');
    }

    public function externalExpenses(): HasMany
    {
        return $this->hasMany(ServiceOrderExternalExpense::class, 'supplier_id');
    }
}
