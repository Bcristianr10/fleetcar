<?php

namespace App\Models;

use Database\Factories\ServiceOrderCustomerPartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Repuesto o insumo que trae el cliente: no sale del inventario ni se cobra, pero queda en la hoja de vida. */
#[Fillable(['service_order_id', 'description', 'quantity', 'unit', 'registered_by_id', 'registered_at'])]
class ServiceOrderCustomerPart extends Model
{
    /** @use HasFactory<ServiceOrderCustomerPartFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'registered_at' => 'datetime'];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_id');
    }
}
