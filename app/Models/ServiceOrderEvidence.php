<?php

namespace App\Models;

use App\Enums\EvidenceTypeEnum;
use Database\Factories\ServiceOrderEvidenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'type', 'file_url', 'disk', 'latitude', 'longitude', 'device_date'])]
class ServiceOrderEvidence extends Model
{
    /** @use HasFactory<ServiceOrderEvidenceFactory> */
    use HasFactory;

    protected $table = 'service_order_evidences';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => EvidenceTypeEnum::class,
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'device_date' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }
}
