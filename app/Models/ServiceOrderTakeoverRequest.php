<?php

namespace App\Models;

use App\Enums\ApprovalStatusEnum;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un mecánico pide sumarse a una orden que atiende otro; un supervisor lo aprueba o lo rechaza. */
#[Fillable(['service_order_id', 'user_id', 'status', 'note', 'resolved_by_id', 'resolved_at', 'resolution_note'])]
class ServiceOrderTakeoverRequest extends Model
{
    protected function casts(): array
    {
        return ['status' => ApprovalStatusEnum::class, 'resolved_at' => 'datetime'];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }
}
