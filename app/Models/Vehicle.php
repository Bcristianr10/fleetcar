<?php

namespace App\Models;

use App\Actions\MaintenanceSchedule;
use App\Enums\AssetCategoryEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\OperationalStatusEnum;
use App\Enums\OwnershipEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['company_id', 'plate', 'current_km', 'average_daily_km', 'current_hours', 'average_daily_hours', 'last_service_on', 'last_service_km', 'last_service_hours', 'next_service_on', 'warranty_until_date', 'warranty_until_km', 'category', 'meter_type', 'description', 'operational_status', 'engine_type_id', 'vin', 'engine_number', 'model', 'color', 'ownership', 'unit_code', 'mounted_on_id'])]
class Vehicle extends Model
{
    /** @use HasFactory<VehicleFactory> */
    use HasFactory;

    protected $table = 'vehicles';

    public $timestamps = false;

    protected $attributes = ['meter_type' => 'KM', 'operational_status' => 'OPERATIVE', 'ownership' => 'INTERNAL'];

    protected function casts(): array
    {
        return [
            'current_km' => 'integer',
            'average_daily_km' => 'decimal:2',
            'current_hours' => 'decimal:1',
            'last_service_on' => 'date',
            'last_service_hours' => 'decimal:1',
            'next_service_on' => 'date',
            'average_daily_hours' => 'decimal:2',
            'warranty_until_date' => 'date',
            'warranty_until_km' => 'integer',
            'category' => AssetCategoryEnum::class,
            'meter_type' => MeterTypeEnum::class,
            'operational_status' => OperationalStatusEnum::class,
            'ownership' => OwnershipEnum::class,
        ];
    }

    /** Segmenta listados y reportes; sin valor válido no filtra. */
    public function scopeOfCategory(Builder $query, ?string $category): void
    {
        $query->when($category === 'UNSET', fn (Builder $query) => $query->whereNull('category'))
            ->when(AssetCategoryEnum::tryFrom((string) $category), fn (Builder $query, AssetCategoryEnum $value) => $query->where('category', $value));
    }

    /** Lectura con su unidad (km u horas). */
    public function formatMeter(?int $value = null): string
    {
        return $this->meter_type === MeterTypeEnum::None ? '—' : number_format($value ?? $this->current_km).' '.$this->meter_type->unit();
    }

    /** Al crear un equipo o cambiar su categoría se ajustan los planes que heredan. */
    protected static function booted(): void
    {
        // El motor solo aplica a cabezales.
        static::saving(function (self $vehicle): void {
            if ($vehicle->category !== AssetCategoryEnum::Tractor) {
                $vehicle->engine_type_id = null;
            }

            // Solo un generador va montado sobre un chasis.
            if ($vehicle->category !== AssetCategoryEnum::Generator) {
                $vehicle->mounted_on_id = null;
            }
        });

        static::saved(function (self $vehicle): void {
            if ($vehicle->wasChanged('category') && $vehicle->category !== AssetCategoryEnum::Chassis) {
                $vehicle->mountedUnit()->update(['mounted_on_id' => null]);
            }

            if ($vehicle->wasRecentlyCreated || $vehicle->wasChanged('category')) {
                app(MaintenanceSchedule::class)->syncVehicle($vehicle);
            }
        });
    }

    public function engineType(): BelongsTo
    {
        return $this->belongsTo(EngineType::class, 'engine_type_id');
    }

    /** Chasis sobre el que va montado este generador. */
    public function mountedOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'mounted_on_id');
    }

    /** Generador que lleva este chasis. */
    public function mountedUnit(): HasOne
    {
        return $this->hasOne(self::class, 'mounted_on_id');
    }

    /** Sin horómetro cargado cuenta desde cero. */
    protected function currentHours(): Attribute
    {
        return Attribute::set(fn (mixed $value): string|float|int => $value ?? 0);
    }

    protected function mountedUnitId(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->mountedUnit?->id);
    }

    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class, 'vehicle_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class, 'vehicle_id');
    }

    public function warrantyApprovals(): HasMany
    {
        return $this->hasMany(WarrantyApproval::class, 'vehicle_id');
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
