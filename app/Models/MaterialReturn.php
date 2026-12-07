<?php

namespace App\Models;

use Database\Factories\MaterialReturnFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_order_id', 'user_id', 'reason', 'date'])]
class MaterialReturn extends Model
{
    /** @use HasFactory<MaterialReturnFactory> */
    use HasFactory;

    protected $table = 'material_returns';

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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function materialReturnLines(): HasMany
    {
        return $this->hasMany(MaterialReturnLine::class, 'material_return_id');
    }
}
