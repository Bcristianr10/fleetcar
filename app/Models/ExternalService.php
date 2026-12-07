<?php

namespace App\Models;

use Database\Factories\ExternalServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_request_id', 'agency', 'cost', 'date', 'details'])]
class ExternalService extends Model
{
    /** @use HasFactory<ExternalServiceFactory> */
    use HasFactory;

    protected $table = 'external_services';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'date' => 'date',
        ];
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ExternalServiceFile::class, 'external_service_id');
    }
}
