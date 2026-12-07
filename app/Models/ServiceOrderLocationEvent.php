<?php

namespace App\Models;

use App\Enums\LocationActionEnum;
use App\Enums\LocationResultEnum;
use Database\Factories\ServiceOrderLocationEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_order_id', 'user_id', 'pause_id', 'action', 'latitude', 'longitude', 'accuracy_meters', 'distance_meters', 'result', 'comment', 'device_date', 'server_date'])]
class ServiceOrderLocationEvent extends Model
{
    /** @use HasFactory<ServiceOrderLocationEventFactory> */
    use HasFactory;

    protected $table = 'service_order_location_events';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'action' => LocationActionEnum::class,
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'accuracy_meters' => 'decimal:2',
            'distance_meters' => 'decimal:2',
            'result' => LocationResultEnum::class,
            'device_date' => 'datetime',
            'server_date' => 'datetime',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pause(): BelongsTo
    {
        return $this->belongsTo(Pause::class, 'pause_id');
    }
}
