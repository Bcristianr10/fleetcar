<?php

namespace App\Models;

use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use Database\Factories\NotificationMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'template_id', 'alert_id', 'channel', 'status', 'attempts', 'sent_at', 'read_at'])]
class NotificationMessage extends Model
{
    /** @use HasFactory<NotificationMessageFactory> */
    use HasFactory;

    protected $table = 'notification_messages';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'channel' => ChannelEnum::class,
            'status' => NotificationStatusEnum::class,
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NotificationTemplate::class, 'template_id');
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class, 'alert_id');
    }
}
