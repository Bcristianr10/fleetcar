<?php

namespace App\Models;

use App\Enums\CheckStageEnum;
use Database\Factories\ServiceOrderChecklistFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_order_id', 'template_id', 'completed_by_id', 'stage', 'date'])]
class ServiceOrderChecklist extends Model
{
    /** @use HasFactory<ServiceOrderChecklistFactory> */
    use HasFactory;

    protected $table = 'service_order_checklists';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'stage' => CheckStageEnum::class,
            'date' => 'datetime',
        ];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ServiceOrderChecklistAnswer::class, 'service_order_checklist_id');
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }
}
