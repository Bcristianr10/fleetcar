<?php

namespace App\Models;

use Database\Factories\MaterialIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_order_id', 'date'])]
class MaterialIssue extends Model
{
    /** @use HasFactory<MaterialIssueFactory> */
    use HasFactory;

    protected $table = 'material_issues';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function materialIssueLines(): HasMany
    {
        return $this->hasMany(MaterialIssueLine::class, 'material_issue_id');
    }
}
