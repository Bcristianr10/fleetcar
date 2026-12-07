<?php

namespace App\Models;

use App\Enums\ChecklistResultEnum;
use Database\Factories\ServiceOrderChecklistAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_checklist_id', 'item_id', 'result', 'note'])]
class ServiceOrderChecklistAnswer extends Model
{
    /** @use HasFactory<ServiceOrderChecklistAnswerFactory> */
    use HasFactory;

    protected $table = 'service_order_checklist_answers';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'result' => ChecklistResultEnum::class,
        ];
    }

    public function serviceOrderChecklist(): BelongsTo
    {
        return $this->belongsTo(ServiceOrderChecklist::class, 'service_order_checklist_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplateItem::class, 'item_id');
    }
}
