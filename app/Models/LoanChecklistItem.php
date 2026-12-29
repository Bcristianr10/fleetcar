<?php

namespace App\Models;

use Database\Factories\LoanChecklistItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Pieza o condición que se revisa al entregar un equipo prestado. */
#[Fillable(['name', 'active'])]
class LoanChecklistItem extends Model
{
    /** @use HasFactory<LoanChecklistItemFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AssetLoanChecklistAnswer::class, 'loan_checklist_item_id');
    }
}
