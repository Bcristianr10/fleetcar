<?php

namespace App\Models;

use App\Enums\OwnershipEnum;
use App\Enums\ReturnConditionEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceSiteEnum;
use Database\Factories\ServiceOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['uuid', 'service_request_id', 'company_id', 'workshop_id', 'status', 'started_at', 'finished_at', 'total_cost', 'estimated_minutes', 'net_minutes', 'diagnosis', 'notes', 'site', 'hourly_cost_applied', 'internal_labor_cost', 'delivered_to', 'rescue_amount', 'service_package_id', 'submitted_at', 'submitted_by_id', 'approved_at', 'approved_by_id'])]
class ServiceOrder extends Model
{
    /** @use HasFactory<ServiceOrderFactory> */
    use HasFactory;

    protected $table = 'service_orders';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'status' => ServiceOrderStatusEnum::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'total_cost' => 'decimal:2',
            'estimated_minutes' => 'integer',
            'net_minutes' => 'integer',
            'site' => ServiceSiteEnum::class,
            'hourly_cost_applied' => 'decimal:2',
            'internal_labor_cost' => 'decimal:2',
            'rescue_amount' => 'decimal:2',
        ];
    }

    /** El valor del servicio de rescate solo se cobra por equipos externos, con el trabajo terminado. */
    public function billsRescue(): bool
    {
        return $this->site === ServiceSiteEnum::Road && $this->finished_at !== null && $this->status !== ServiceOrderStatusEnum::Voided
            && $this->serviceRequest->vehicle->ownership === OwnershipEnum::External;
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'service_request_id');
    }

    /** Mecánicos que atienden la orden, a la vez o por turnos; el principal siempre está incluido. */
    public function assignedMechanics(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'service_order_mechanics', 'service_order_id', 'user_id')->withPivot(['assigned_by_id', 'assigned_at']);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class, 'service_order_id');
    }

    public function emergencyPurchases(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'service_order_id');
    }

    /** Costo real: materiales y gastos externos, con la mano de obra interna en lugar de la tarifa fija. */
    protected function realCost(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->internal_labor_cost === null ? null : bcadd(
            bcsub($this->total_cost, (string) $this->labors->sum('applied_rate'), 2), $this->internal_labor_cost, 2,
        ));
    }

    /** Ganancia sobre los repuestos usados; solo se cobra a equipos externos. Lo devuelto en buen estado no cuenta. */
    public function partsMargin(): float
    {
        $this->loadMissing('materialIssues.materialIssueLines.materialReturnLines');

        return round($this->materialIssues->flatMap->materialIssueLines->sum(fn (MaterialIssueLine $line): float => ((float) $line->quantity
            - (float) $line->materialReturnLines->where('status', ReturnConditionEnum::Good)->sum('quantity'))
            * (float) $line->unit_cost * (float) $line->margin_percent / 100), 2);
    }

    public function takeoverRequests(): HasMany
    {
        return $this->hasMany(ServiceOrderTakeoverRequest::class, 'service_order_id');
    }

    public function pauses(): HasMany
    {
        return $this->hasMany(Pause::class, 'service_order_id');
    }

    public function labors(): HasMany
    {
        return $this->hasMany(ServiceOrderLabor::class, 'service_order_id');
    }

    public function materialIssues(): HasMany
    {
        return $this->hasMany(MaterialIssue::class, 'service_order_id');
    }

    public function serviceOrderChecklists(): HasMany
    {
        return $this->hasMany(ServiceOrderChecklist::class, 'service_order_id');
    }

    /** Número visible: fecha de la solicitud (aaaammdd) seguida del id, p. ej. 2026120915. */
    protected function number(): Attribute
    {
        return Attribute::get(fn (): string => $this->serviceRequest->date->timezone('America/Bogota')->format('Ymd').$this->id);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(ServiceOrderEvidence::class, 'service_order_id');
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(ServiceOrderSignature::class, 'service_order_id');
    }

    public function locationEvents(): HasMany
    {
        return $this->hasMany(ServiceOrderLocationEvent::class, 'service_order_id');
    }

    public function historicalPartUsages(): HasMany
    {
        return $this->hasMany(HistoricalPartUsage::class, 'service_order_id');
    }

    public function materialReturns(): HasMany
    {
        return $this->hasMany(MaterialReturn::class, 'service_order_id');
    }

    public function voids(): HasMany
    {
        return $this->hasMany(ServiceOrderVoid::class, 'service_order_id');
    }

    public function servicePackage(): BelongsTo
    {
        return $this->belongsTo(ServicePackage::class, 'service_package_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ServiceOrderReview::class, 'service_order_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_id');
    }

    public function customerParts(): HasMany
    {
        return $this->hasMany(ServiceOrderCustomerPart::class, 'service_order_id');
    }

    public function externalExpenses(): HasMany
    {
        return $this->hasMany(ServiceOrderExternalExpense::class, 'service_order_id');
    }
}
