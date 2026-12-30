<?php

namespace App\Models;

use App\Enums\LoanConditionEnum;
use Database\Factories\AssetLoanChecklistAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Estado de una pieza al entregar el equipo. */
#[Fillable(['asset_loan_id', 'loan_checklist_item_id', 'condition', 'notes'])]
class AssetLoanChecklistAnswer extends Model
{
    /** @use HasFactory<AssetLoanChecklistAnswerFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['condition' => LoanConditionEnum::class];
    }

    public function assetLoan(): BelongsTo
    {
        return $this->belongsTo(AssetLoan::class, 'asset_loan_id');
    }

    public function loanChecklistItem(): BelongsTo
    {
        return $this->belongsTo(LoanChecklistItem::class, 'loan_checklist_item_id');
    }
}
