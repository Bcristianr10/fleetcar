<?php

namespace App\Models;

use App\Enums\ActivityActionEnum;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'entity', 'entity_id', 'action', 'old_value', 'new_value', 'ip', 'device', 'date'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    protected $table = 'activity_logs';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'action' => ActivityActionEnum::class,
            'old_value' => 'array',
            'new_value' => 'array',
            'date' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn (): bool => false);
        static::deleting(fn (): bool => false);
    }

    public static function record(Model $entity, ActivityActionEnum $action, ?array $oldValue = null, ?array $newValue = null): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'entity' => $entity->getTable(),
            'entity_id' => $entity->getKey(),
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'ip' => request()->ip(),
            'device' => str(request()->userAgent())->limit(197)->value(),
            'date' => now(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
