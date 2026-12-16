<?php

namespace App\Models;

use App\Enums\AlertStatusEnum;
use App\Enums\ApprovalStatusEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\PermissionsEnum;
use App\Enums\VoidStatusEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\OfflineOperationStatusEnum;
use Database\Factories\AlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['alert_type_id', 'entity', 'entity_id', 'message', 'due_on', 'notify_on', 'status', 'created_on', 'triggered_at', 'handled_at', 'handled_by'])]
class Alert extends Model
{
    /** @use HasFactory<AlertFactory> */
    use HasFactory;

    protected $table = 'alerts';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'notify_on' => 'date',
            'status' => AlertStatusEnum::class,
            'created_on' => 'datetime',
            'triggered_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    /** Si el usuario puede abrir algo desde la alerta. No consulta la base: sirve para los listados. */
    public function hasDetail(User $user): bool
    {
        $permissions = match ($this->entity) {
            'purchase_orders' => [PermissionsEnum::ViewPurchaseOrders],
            'service_orders' => [PermissionsEnum::ViewServiceOrders],
            'service_order_external_expenses' => [PermissionsEnum::ApproveExpenses, PermissionsEnum::ViewServiceOrders],
            'service_order_voids' => [PermissionsEnum::ApproveVoids, PermissionsEnum::ViewServiceOrders],
            'odometer_readings' => [PermissionsEnum::ApproveOdometerReadings, PermissionsEnum::ViewVehicles],
            'offline_operations' => [PermissionsEnum::ReviewSyncConflicts],
            'batches' => [PermissionsEnum::ViewInventory],
            'vehicles' => [PermissionsEnum::ViewVehicles],
            'indicators' => [PermissionsEnum::ViewIndicators, PermissionsEnum::ExecuteServiceOrders],
            'asset_loans' => [PermissionsEnum::ViewAssetLoans],
            'warranty_approvals' => [PermissionsEnum::ApproveWarrantyWork, PermissionsEnum::ViewVehicles],
            'maintenance_plans' => [PermissionsEnum::ViewMaintenanceCalendar],
            default => [],
        };

        return collect($permissions)->contains(fn (PermissionsEnum $permission): bool => $user->can($permission->value));
    }

    /** Detalle de lo que originó la alerta; si aún espera decisión, la pantalla donde se decide. */
    public function detailUrl(User $user): ?string
    {
        if (! $this->hasDetail($user)) {
            return null;
        }

        $can = fn (PermissionsEnum $permission): bool => $user->can($permission->value);
        $order = fn (?ServiceOrder $order): ?string => $order && $can(PermissionsEnum::ViewServiceOrders) && $order->serviceRequest->isVisibleTo($user)
            ? route('service-orders.show', $order) : null;

        return match ($this->entity) {
            'purchase_orders' => PurchaseOrder::find($this->entity_id) ? route('purchases.show', $this->entity_id) : null,
            'service_orders' => $order(ServiceOrder::find($this->entity_id)),
            'service_order_external_expenses' => ($expense = ServiceOrderExternalExpense::find($this->entity_id)) && $expense->status === ExpenseStatusEnum::Pending && $can(PermissionsEnum::ApproveExpenses)
                ? route('expenses.index') : $order($expense?->serviceOrder),
            'service_order_voids' => ($void = ServiceOrderVoid::find($this->entity_id)) && $void->status === VoidStatusEnum::Requested && $can(PermissionsEnum::ApproveVoids)
                ? route('voids.index') : $order($void?->serviceOrder),
            'odometer_readings' => match (true) {
                ! ($reading = OdometerReading::find($this->entity_id)) => null,
                $reading->status === OdometerReadingStatusEnum::Suspicious && $can(PermissionsEnum::ApproveOdometerReadings) => route('odometer-readings.index'),
                $can(PermissionsEnum::ViewVehicles) => route('vehicles.history', $reading->vehicle_id),
                default => null,
            },
            'offline_operations' => OfflineOperation::find($this->entity_id)?->status === OfflineOperationStatusEnum::Conflict ? route('sync-conflicts.index') : null,
            'batches' => route('inventory.index'),
            'vehicles' => Vehicle::find($this->entity_id) ? route('vehicles.history', $this->entity_id) : null,
            'indicators' => route('indicators.index'),
            'maintenance_plans' => route('maintenance.index'),
            'warranty_approvals' => match (true) {
                ! ($approval = WarrantyApproval::find($this->entity_id)) => null,
                $approval->status === ApprovalStatusEnum::Pending && $can(PermissionsEnum::ApproveWarrantyWork) => route('warranty-approvals.index'),
                $can(PermissionsEnum::ViewVehicles) => route('vehicles.history', $approval->vehicle_id),
                default => null,
            },
            'asset_loans' => AssetLoan::find($this->entity_id) ? route('asset-loans.show', $this->entity_id) : null,
        };
    }

    public function alertType(): BelongsTo
    {
        return $this->belongsTo(AlertType::class, 'alert_type_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function partAlert(): HasOne
    {
        return $this->hasOne(PartAlert::class, 'alert_id');
    }

    public function notificationMessages(): HasMany
    {
        return $this->hasMany(NotificationMessage::class, 'alert_id');
    }
}
