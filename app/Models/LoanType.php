<?php

namespace App\Models;

use Database\Factories\LoanTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active', 'is_rental'])]
class LoanType extends Model
{
    /** @use HasFactory<LoanTypeFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'is_rental' => 'boolean'];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(AssetLoan::class, 'loan_type_id');
    }
}
