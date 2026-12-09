<?php

namespace App\Models;

use App\Enums\CheckStageEnum;
use Database\Factories\ServiceOrderSignatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'stage', 'signer_name', 'signer_document', 'signature_url', 'disk', 'date'])]
class ServiceOrderSignature extends Model
{
    /** @use HasFactory<ServiceOrderSignatureFactory> */
    use HasFactory;

    protected $table = 'service_order_signatures';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'stage' => CheckStageEnum::class,
            'date' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }
}
