<?php

namespace App\Models;

use Database\Factories\JobTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['job_category_id', 'name', 'flat_rate', 'estimated_duration_minutes'])]
class JobType extends Model
{
    /** @use HasFactory<JobTypeFactory> */
    use HasFactory;

    protected $table = 'job_types';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'flat_rate' => 'decimal:2',
            'estimated_duration_minutes' => 'integer',
        ];
    }

    public function jobCategory(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }

    /** Repuestos que se sugieren al hacer este trabajo. */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_job_type');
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
