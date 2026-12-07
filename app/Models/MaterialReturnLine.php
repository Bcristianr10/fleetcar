<?php

namespace App\Models;

use App\Enums\ReturnConditionEnum;
use Database\Factories\MaterialReturnLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['material_return_id', 'material_issue_line_id', 'quantity', 'status'])]
class MaterialReturnLine extends Model
{
    /** @use HasFactory<MaterialReturnLineFactory> */
    use HasFactory;

    protected $table = 'material_return_lines';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'status' => ReturnConditionEnum::class,
        ];
    }

    public function materialReturn(): BelongsTo
    {
        return $this->belongsTo(MaterialReturn::class, 'material_return_id');
    }

    public function materialIssueLine(): BelongsTo
    {
        return $this->belongsTo(MaterialIssueLine::class, 'material_issue_line_id');
    }
}
