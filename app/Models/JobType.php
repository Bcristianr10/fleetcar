<?php

namespace App\Models;

use Database\Factories\JobTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'flat_rate', 'estimated_duration_minutes', 'alerts_outside_area'])]
class JobType extends Model
{
    /** @use HasFactory<JobTypeFactory> */
    use HasFactory;

    protected $table = 'job_types';

    public $timestamps = false;

    protected $attributes = ['alerts_outside_area' => true];

    protected function casts(): array
    {
        return [
            'flat_rate' => 'decimal:2',
            'estimated_duration_minutes' => 'integer',
            'alerts_outside_area' => 'boolean',
        ];
    }

    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class, 'job_type_id');
    }

    public function labors(): HasMany
    {
        return $this->hasMany(ServiceOrderLabor::class, 'job_type_id');
    }
}
