<?php

namespace App\Models;

use App\Enums\ApprovalStatusEnum;
use Database\Factories\WarrantyApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vehicle_id', 'requested_by_id', 'resolved_by_id', 'service_request_id', 'status', 'reason', 'rejection_reason', 'requested_at', 'resolved_at'])]
class WarrantyApproval extends Model
{
    /** @use HasFactory<WarrantyApprovalFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status' => ApprovalStatusEnum::class,
            'requested_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** Aprobadas que ninguna orden ha usado. */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', ApprovalStatusEnum::Approved)->whereNull('service_request_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }
}
