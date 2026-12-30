<?php

namespace App\Models;

use App\Enums\OdometerReadingStatusEnum;
use Database\Factories\OdometerReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['vehicle_id', 'user_id', 'service_request_id', 'km', 'hours', 'photo_url', 'disk', 'status', 'justification', 'date'])]
class OdometerReading extends Model
{
    /** @use HasFactory<OdometerReadingFactory> */
    use HasFactory;

    protected $table = 'odometer_readings';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'km' => 'integer',
            'hours' => 'decimal:1',
            'status' => OdometerReadingStatusEnum::class,
            'date' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }
}
