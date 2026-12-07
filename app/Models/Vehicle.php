<?php

namespace App\Models;

use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'plate', 'current_km', 'average_daily_km', 'warranty_until_date', 'warranty_until_km'])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    protected $table = 'vehicles';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'current_km' => 'integer',
            'average_daily_km' => 'decimal:2',
            'warranty_until_date' => 'date',
            'warranty_until_km' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'vehicle_id');
    }

    public function partAlerts(): HasMany
    {
        return $this->hasMany(PartAlert::class, 'vehicle_id');
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class, 'vehicle_id');
    }

    public function indicatorValues(): HasMany
    {
        return $this->hasMany(IndicatorValue::class, 'vehicle_id');
    }
}
