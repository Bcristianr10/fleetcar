<?php

namespace App\Models;

use App\Enums\CheckStageEnum;
use Database\Factories\ChecklistTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'stage', 'active'])]
class ChecklistTemplate extends Model
{
    /** @use HasFactory<ChecklistTemplateFactory> */
    use HasFactory;

    protected $table = 'checklist_templates';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'stage' => CheckStageEnum::class,
            'active' => 'boolean',
        ];
    }

    public function templateItems(): HasMany
    {
        return $this->hasMany(ChecklistTemplateItem::class, 'template_id');
    }

    public function serviceOrderChecklists(): HasMany
    {
        return $this->hasMany(ServiceOrderChecklist::class, 'template_id');
    }
}
