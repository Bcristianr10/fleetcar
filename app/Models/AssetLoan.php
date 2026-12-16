<?php

namespace App\Models;

use App\Enums\LoanConditionEnum;
use Database\Factories\AssetLoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['vehicle_id', 'loan_type_id', 'registered_by_id', 'borrower_name', 'borrower_document', 'borrower_phone', 'out_on', 'expected_return_on', 'returned_on', 'location', 'departure_condition', 'departure_notes', 'return_condition', 'return_notes', 'rental_amount', 'damage_amount'])]
class AssetLoan extends Model
{
    /** @use HasFactory<AssetLoanFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'out_on' => 'date',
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

    public function notes(): HasMany
    {
        return $this->hasMany(AssetLoanNote::class, 'asset_loan_id');
    }
}
