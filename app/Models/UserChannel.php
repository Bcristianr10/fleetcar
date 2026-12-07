<?php

namespace App\Models;

use App\Enums\ChannelEnum;
use Database\Factories\UserChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'channel', 'destination', 'active'])]
class UserChannel extends Model
{
    /** @use HasFactory<UserChannelFactory> */
    use HasFactory;

    protected $table = 'user_channels';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'channel' => ChannelEnum::class,
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
