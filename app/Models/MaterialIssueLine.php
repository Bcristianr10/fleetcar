<?php

namespace App\Models;

use Database\Factories\MaterialIssueLineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['material_issue_id', 'batch_id', 'quantity', 'unit_cost', 'margin_percent', 'position'])]
class MaterialIssueLine extends Model
{
    /** @use HasFactory<MaterialIssueLineFactory> */
    use HasFactory;

    protected $table = 'material_issue_lines';

    /** Cantidad sin devolver; se calcula al consultar, no es una columna. */
    public ?string $outstanding = null;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:3',
            'unit_cost' => 'decimal:2',
            'margin_percent' => 'decimal:2',
        ];
    }

    public function materialIssue(): BelongsTo
    {
        return $this->belongsTo(MaterialIssue::class, 'material_issue_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function partAlert(): HasOne
    {
        return $this->hasOne(PartAlert::class, 'material_issue_line_id');
    }

    public function materialReturnLines(): HasMany
    {
        return $this->hasMany(MaterialReturnLine::class, 'material_issue_line_id');
    }
}
