<?php

namespace App\Models;

use App\Enums\TaskSessionEndEnum;
use Database\Factories\ServiceOrderTaskSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Tramo de trabajo de un mecánico en una tarea: de cuándo a cuándo, y por qué se detuvo. */
#[Fillable(['service_order_labor_id', 'user_id', 'started_at', 'ended_at', 'pause_reason', 'end_kind'])]
class ServiceOrderTaskSession extends Model
{
    /** @use HasFactory<ServiceOrderTaskSessionFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'end_kind' => TaskSessionEndEnum::class,
        ];
    }

    public function labor(): BelongsTo
    {
        return $this->belongsTo(ServiceOrderLabor::class, 'service_order_labor_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function minutes(?Carbon $until = null): int
    {
        return max(0, (int) round($this->started_at->diffInSeconds($this->ended_at ?? $until ?? now()) / 60));
    }
}
