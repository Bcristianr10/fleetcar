<?php

namespace App\Models;

use App\Enums\TaskStatusEnum;
use Database\Factories\ServiceOrderLaborFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Renglón de trabajo de la orden: es también la tarea que los mecánicos van marcando. */
#[Fillable(['service_order_id', 'job_type_id', 'applied_rate', 'note', 'status', 'completed_at', 'completed_by_id', 'added_by_id', 'added_during_progress'])]
class ServiceOrderLabor extends Model
{
    /** @use HasFactory<ServiceOrderLaborFactory> */
    use HasFactory;

    protected $table = 'service_order_labors';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'applied_rate' => 'decimal:2',
            'status' => TaskStatusEnum::class,
            'completed_at' => 'datetime',
            'added_during_progress' => 'boolean',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(JobType::class, 'job_type_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ServiceOrderTaskSession::class, 'service_order_labor_id');
    }
}
