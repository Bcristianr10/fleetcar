<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Navegador de un usuario que acepta notificaciones push. */
#[Fillable(['user_id', 'endpoint_hash', 'endpoint', 'public_key', 'auth_token'])]
class PushSubscription extends Model
{
    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
