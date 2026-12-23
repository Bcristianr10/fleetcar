<?php

namespace App\Models;

use App\Enums\LoanConditionEnum;
use Database\Factories\AssetLoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['vehicle_id', 'loan_type_id', 'registered_by_id', 'borrower_name', 'borrower_document', 'borrower_phone', 'out_on', 'expected_return_on', 'returned_on', 'location', 'out_at', 'receiving_company', 'departure_signature_url', 'departure_signature_disk', 'damage_notes', 'photos_required', 'departure_condition', 'departure_notes', 'return_condition', 'return_notes', 'rental_amount', 'damage_amount'])]
class AssetLoan extends Model
{
    /** @use HasFactory<AssetLoanFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'out_on' => 'date',
            'out_at' => 'datetime',
            'photos_required' => 'boolean',
            'expected_return_on' => 'date',
            'returned_on' => 'date',
            'departure_condition' => LoanConditionEnum::class,
            'return_condition' => LoanConditionEnum::class,
            'rental_amount' => 'decimal:2',
            'damage_amount' => 'decimal:2',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->returned_on === null && $this->expected_return_on->lt(today());
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function loanType(): BelongsTo
    {
        return $this->belongsTo(LoanType::class, 'loan_type_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(AssetLoanPhoto::class, 'asset_loan_id');
    }

    public function checklistAnswers(): HasMany
    {
        return $this->hasMany(AssetLoanChecklistAnswer::class, 'asset_loan_id');
    }

    /** Días completos que lleva fuera (o que estuvo fuera). */
    public function daysOut(): int
    {
        return (int) $this->out_on->diffInDays($this->returned_on ?? today());
    }

    public function notes(): HasMany
    {
        return $this->hasMany(AssetLoanNote::class, 'asset_loan_id');
    }
}
