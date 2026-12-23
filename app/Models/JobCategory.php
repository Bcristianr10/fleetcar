<?php

namespace App\Models;

use Database\Factories\JobCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active'])]
class JobCategory extends Model
{
    /** @use HasFactory<JobCategoryFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** Categoría de respaldo para trabajos creados sin clasificar (importaciones). */
    public static function general(): self
    {
        return self::firstOrCreate(['name' => 'General']);
    }

    public function jobTypes(): HasMany
    {
        return $this->hasMany(JobType::class, 'job_category_id');
    }
}
