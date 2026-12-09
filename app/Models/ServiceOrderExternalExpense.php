<?php

namespace App\Models;

use App\Enums\ExpenseStatusEnum;
use Database\Factories\ServiceOrderExternalExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'supplier_id', 'registered_by_id', 'resolved_by_id', 'description', 'amount', 'invoice_number', 'file_url', 'disk', 'status', 'rejection_reason', 'registered_at', 'resolved_at'])]
class ServiceOrderExternalExpense extends Model
{
    /** @use HasFactory<ServiceOrderExternalExpenseFactory> */
    use HasFactory;

    protected $table = 'service_order_external_expenses';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => ExpenseStatusEnum::class,
            'registered_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_id');
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_id');
    }
}
