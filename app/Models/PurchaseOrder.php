<?php

namespace App\Models;

use App\Enums\PaymentTermsEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Enums\ReceiptFlowEnum;
use Database\Factories\PurchaseOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['supplier_id', 'company_id', 'workshop_id', 'created_by', 'approved_by', 'status', 'rejection_reason', 'date', 'receipt_flow', 'payment_terms', 'is_emergency', 'service_order_id'])]
class PurchaseOrder extends Model
{
    /** @use HasFactory<PurchaseOrderFactory> */
    use HasFactory;

    protected $table = 'purchase_orders';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status' => PurchaseOrderStatusEnum::class,
            'date' => 'datetime',
            'receipt_flow' => ReceiptFlowEnum::class,
            'payment_terms' => PaymentTermsEnum::class,
            'is_emergency' => 'boolean',
        ];
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [PurchaseOrderStatusEnum::PendingApproval, PurchaseOrderStatusEnum::Rejected], true);
    }

    public function isReceivable(): bool
    {
        return in_array($this->status, [PurchaseOrderStatusEnum::Approved, PurchaseOrderStatusEnum::Partial], true);
    }

    /** Órdenes que el usuario puede recibir: abiertas y, si tiene talleres asignados, solo las de ellos. */
    public function scopeReceivableBy(Builder $query, User $user): void
    {
        $workshopIds = $user->workshops()->pluck('workshops.id');

        $query->whereIn('status', [PurchaseOrderStatusEnum::Approved, PurchaseOrderStatusEnum::Partial])
            ->when($workshopIds->isNotEmpty(), fn (Builder $query) => $query->whereIn('workshop_id', $workshopIds));
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'purchase_order_id');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'purchase_order_id');
    }
}
