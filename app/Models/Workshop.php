<?php

namespace App\Models;

use Database\Factories\WorkshopFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active', 'latitude', 'longitude', 'radius_meters', 'tolerance_meters', 'requires_location'])]
class Workshop extends Model
{
    /** @use HasFactory<WorkshopFactory> */
    use HasFactory;

    protected $table = 'workshops';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'radius_meters' => 'integer',
            'tolerance_meters' => 'integer',
            'requires_location' => 'boolean',
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'workshop_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'workshop_id');
    }

    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'source_workshop_id');
    }

    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'destination_workshop_id');
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class, 'workshop_id');
    }

    public function indicatorValues(): HasMany
    {
        return $this->hasMany(IndicatorValue::class, 'workshop_id');
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_workshop');
    }

    /** Talleres en los que rota cada mecánico. */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_workshop');
    }
}
