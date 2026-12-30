<?php

namespace App\Models;

use App\Enums\AssetCategoryEnum;
use Database\Factories\MaintenancePlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['vehicle_id', 'category', 'template_id', 'is_excluded', 'job_type_id', 'interval_days', 'interval_meter', 'interval_hours', 'last_done_on', 'last_done_meter', 'last_done_hours', 'warn_hours', 'warn_km', 'warn_days', 'next_due_on', 'active'])]
class MaintenancePlan extends Model
{
    /** @use HasFactory<MaintenancePlanFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'interval_days' => 'integer',
            'interval_meter' => 'integer',
            'last_done_on' => 'date',
            'last_done_meter' => 'integer',
            'interval_hours' => 'integer',
            'last_done_hours' => 'decimal:1',
            'warn_hours' => 'integer',
            'warn_km' => 'integer',
            'warn_days' => 'integer',
            'next_due_on' => 'date',
            'active' => 'boolean',
            'is_excluded' => 'boolean',
            'category' => AssetCategoryEnum::class,
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(JobType::class, 'job_type_id');
    }

    /** Plantilla de categoría de la que nace este plan. */
    public function template(): BelongsTo
    {
        return $this->belongsTo(self::class, 'template_id');
    }

    /** Planes por equipo generados desde esta plantilla. */
    public function instances(): HasMany
    {
        return $this->hasMany(self::class, 'template_id');
    }

    /** Plantilla de categoría: no tiene equipo ni fechas propias. */
    public function isTemplate(): bool
    {
        return $this->vehicle_id === null;
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'maintenance_plan_id');
    }
}
