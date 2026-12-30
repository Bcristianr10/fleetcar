<?php

namespace App\Models;

use App\Enums\ServiceRequestTypeEnum;
use Database\Factories\ServiceRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['vehicle_id', 'mechanic_id', 'type', 'mileage', 'under_warranty', 'date', 'is_retroactive', 'recorded_by_id', 'maintenance_plan_id', 'linked_vehicle_id'])]
class ServiceRequest extends Model
{
    /** @use HasFactory<ServiceRequestFactory> */
    use HasFactory;

    protected $table = 'service_requests';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => ServiceRequestTypeEnum::class,
            'mileage' => 'integer',
            'under_warranty' => 'boolean',
            'date' => 'datetime',
            'is_retroactive' => 'boolean',
        ];
    }

    /** El mecánico solo ve lo suyo; oficina, aprobador y administrador ven todo. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->unless($user->seesAllServiceOrders(), fn (Builder $query) => $query->where(fn (Builder $query) => $query->where('mechanic_id', $user->id)
            ->orWhereHas('serviceOrder.assignedMechanics', fn (Builder $query) => $query->whereKey($user->id))));
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->seesAllServiceOrders() || $this->mechanic_id === $user->id || (bool) $this->serviceOrder?->assignedMechanics()->whereKey($user->id)->exists();
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    /** Equipo que se asocia o se separa del de la orden. */
    public function linkedVehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'linked_vehicle_id');
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mechanic_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_id');
    }

    public function maintenancePlan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id');
    }

    public function externalService(): HasOne
    {
        return $this->hasOne(ExternalService::class, 'service_request_id');
    }

    /** Aprobación del supervisor que permitió atender en casa un equipo con garantía vigente. */
    public function warrantyApproval(): HasOne
    {
        return $this->hasOne(WarrantyApproval::class, 'service_request_id');
    }

    public function serviceOrder(): HasOne
    {
        return $this->hasOne(ServiceOrder::class, 'service_request_id');
    }

    public function odometerReadings(): HasMany
    {
        return $this->hasMany(OdometerReading::class, 'service_request_id');
    }
}
