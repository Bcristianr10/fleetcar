<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $table = 'companies';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'company_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'company_id');
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'company_id');
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class, 'company_id');
    }

    public function indicatorValues(): HasMany
    {
        return $this->hasMany(IndicatorValue::class, 'company_id');
    }

    public function workshops(): BelongsToMany
    {
        return $this->belongsToMany(Workshop::class, 'company_workshop');
    }
}
