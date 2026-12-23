<?php

namespace App\Models;

use App\Enums\ReviewDecisionEnum;
use Database\Factories\ServiceOrderReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Decisión del supervisor sobre una orden terminada: aprobada o devuelta con su motivo. */
#[Fillable(['service_order_id', 'user_id', 'decision', 'notes', 'created_at'])]
class ServiceOrderReview extends Model
{
    /** @use HasFactory<ServiceOrderReviewFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['decision' => ReviewDecisionEnum::class, 'created_at' => 'datetime'];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
