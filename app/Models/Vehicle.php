<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    /**
     * Vigente si cumple todos los límites definidos (fecha y kilometraje).
     * Un kilometraje menor al ya registrado no devuelve la garantía.
     */
    public function isUnderWarranty(int $km, CarbonInterface $at): bool
    {
        $km = max($km, (int) $this->current_km);

        return ($this->warranty_until_date !== null || $this->warranty_until_km !== null)
            && ($this->warranty_until_date === null || $at->toDateString() <= $this->warranty_until_date->toDateString())
            && ($this->warranty_until_km === null || $km <= $this->warranty_until_km);
    }
}
