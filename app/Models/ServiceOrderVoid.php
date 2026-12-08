<?php

namespace App\Models;

use App\Enums\VoidStatusEnum;
use Database\Factories\ServiceOrderVoidFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'requested_by_id', 'authorized_by_id', 'reason', 'status', 'requested_at', 'resolved_at', 'rejection_reason'])]
class ServiceOrderVoid extends Model
{
    /** @use HasFactory<ServiceOrderVoidFactory> */
    use HasFactory;

    protected $table = 'service_order_voids';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status' => VoidStatusEnum::class,
            'requested_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_id');
    }
}
