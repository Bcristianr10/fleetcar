<?php

namespace App\Models;

use Database\Factories\PauseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_order_id', 'reason', 'started_at', 'finished_at'])]
class Pause extends Model
{
    /** @use HasFactory<PauseFactory> */
    use HasFactory;

    protected $table = 'pauses';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function locationEvents(): HasMany
    {
        return $this->hasMany(ServiceOrderLocationEvent::class, 'pause_id');
    }
}
