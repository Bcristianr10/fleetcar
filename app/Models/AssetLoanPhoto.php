<?php

namespace App\Models;

use App\Enums\LoanPhotoStageEnum;
use Database\Factories\AssetLoanPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto del estado del equipo al salir o al volver. */
#[Fillable(['asset_loan_id', 'stage', 'file_url', 'disk', 'original_name'])]
class AssetLoanPhoto extends Model
{
    /** @use HasFactory<AssetLoanPhotoFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['stage' => LoanPhotoStageEnum::class];
    }

    public function assetLoan(): BelongsTo
    {
        return $this->belongsTo(AssetLoan::class, 'asset_loan_id');
    }
}
