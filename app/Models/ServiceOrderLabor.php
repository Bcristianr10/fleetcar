<?php

namespace App\Models;

use Database\Factories\ServiceOrderLaborFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'job_type_id', 'applied_rate', 'note'])]
class ServiceOrderLabor extends Model
{
    /** @use HasFactory<ServiceOrderLaborFactory> */
    use HasFactory;

    protected $table = 'service_order_labors';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'applied_rate' => 'decimal:2',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function jobType(): BelongsTo
    {
        return $this->belongsTo(JobType::class, 'job_type_id');
    }
}
