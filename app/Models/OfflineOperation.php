<?php

namespace App\Models;

use App\Enums\OfflineOperationStatusEnum;
use Database\Factories\OfflineOperationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['uuid', 'user_id', 'type', 'payload', 'device_date', 'synced_at', 'status', 'details'])]
class OfflineOperation extends Model
{
    /** @use HasFactory<OfflineOperationFactory> */
    use HasFactory;

    protected $table = 'offline_operations';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'device_date' => 'datetime',
            'synced_at' => 'datetime',
            'status' => OfflineOperationStatusEnum::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
