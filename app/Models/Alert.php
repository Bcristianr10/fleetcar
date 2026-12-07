<?php

namespace App\Models;

use App\Enums\AlertStatusEnum;
use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['alert_type_id', 'entity', 'entity_id', 'message', 'due_on', 'notify_on', 'status', 'created_on', 'triggered_at', 'handled_at', 'handled_by'])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    protected $table = 'alerts';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'notify_on' => 'date',
            'status' => AlertStatusEnum::class,
            'created_on' => 'datetime',
            'triggered_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    public function alertType(): BelongsTo
    {
        return $this->belongsTo(AlertType::class, 'alert_type_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function partAlert(): HasOne
    {
        return $this->hasOne(PartAlert::class, 'alert_id');
    }

    public function notificationMessages(): HasMany
    {
        return $this->hasMany(NotificationMessage::class, 'alert_id');
    }
}
