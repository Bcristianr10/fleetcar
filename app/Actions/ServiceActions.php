<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Models\Stock;
use App\Models\MaterialIssueLine;
use App\Models\Batch;
use App\Enums\AlertTypeEnum;
use App\Enums\ApprovalStatusEnum;
use App\Enums\VoidStatusEnum;
use App\Models\Alert;
use App\Enums\PartAlertCriterionEnum;
use App\Enums\ItemTypeEnum;
use App\Enums\MeterTypeEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\CheckStageEnum;
use App\Enums\ReviewDecisionEnum;
use App\Enums\TaskSessionEndEnum;
use App\Enums\TaskStatusEnum;
use App\Models\ServiceOrderTaskSession;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Enums\ServiceSiteEnum;
use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\JobType;
use App\Models\MaterialIssue;
use App\Models\PartAlert;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Reglas del servicio. Las usa la sincronización; $at es la hora real del teléfono.
 * Siempre se llaman dentro de una transacción.
 */
class ServiceActions
{
    public function __construct(private FieldControlActions $control, private Notifier $notifier, private MaintenanceSchedule $maintenance, private AssetLinkActions $links, private TaskActions $tasks) {}

    /** Orden interna: sin garantía vigente, o con la aprobación de un supervisor. */
    public function createOrder(array $payload, User $mechanic, Carbon $at, string $uuid): ServiceOrder
    {
        $isLink = ServiceRequestTypeEnum::tryFrom((string) ($payload['type'] ?? ''))?->isLink() ?? false;
        $data = $this->validate($payload, [
            'workshop_id' => ['required', 'integer'],
            'linked_vehicle_id' => [$isLink ? 'required' : 'nullable', 'integer', 'exists:vehicles,id'],
            'job_type_ids' => $isLink ? ['nullable', 'array'] : ['required', 'array', 'min:1'],
            'job_type_ids.*' => ['integer', 'distinct', 'exists:job_types,id'],
            'site' => ['nullable', Rule::enum(ServiceSiteEnum::class)],
            'service_package_id' => ['nullable', 'integer', 'exists:service_packages,id'],
        ]);
        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

        $underWarranty = $vehicle->isUnderWarranty($data['km'], $at);
        $approval = $underWarranty ? $vehicle->warrantyApprovals()->available()->oldest('resolved_at')->first() : null;
        $this->ensure(! $underWarranty || $approval !== null, __('The vehicle is under factory warranty.'));
        $this->ensure(
            $mechanic->workshops()->whereKey($data['workshop_id'])->whereHas('companies', fn ($query) => $query->whereKey($vehicle->company_id))->exists(),
            __('The workshop is not assigned to you or does not serve this company.'),
        );
        $this->ensure(
            ! ServiceOrder::whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided])
                ->whereHas('serviceRequest', fn ($query) => $query->where('vehicle_id', $vehicle->id))->exists(),
            __('The vehicle already has an open service order.'),
        );

        if ($isLink) {
            $linked = Vehicle::findOrFail($data['linked_vehicle_id']);
            [$generator, $chassis] = $this->links->orderPair($vehicle, $linked);
            $data['type'] === ServiceRequestTypeEnum::Attach->value ? $this->links->ensureCanAttach($generator, $chassis) : $this->links->ensureCanDetach($generator, $chassis);
        }

        $jobTypes = JobType::findMany($data['job_type_ids'] ?? []);

        $request = $this->createRequest($data, $vehicle, $mechanic, $at, $underWarranty);
        $approval?->update(['service_request_id' => $request->id]);

        $order = $request->serviceOrder()->create([
            'uuid' => $uuid,
            'company_id' => $vehicle->company_id,
            'workshop_id' => $data['workshop_id'],
            'status' => ServiceOrderStatusEnum::Open,
            'service_package_id' => $data['service_package_id'] ?? null,
            'site' => $data['site'] ?? ServiceSiteEnum::Workshop,
            'total_cost' => $jobTypes->reduce(fn (string $total, JobType $jobType): string => bcadd($total, $jobType->flat_rate, 2), '0.00'),
            'estimated_minutes' => $jobTypes->sum('estimated_duration_minutes'),
        ]);
        $order->assignedMechanics()->attach($mechanic->id, ['assigned_by_id' => $mechanic->id, 'assigned_at' => $at]);
        $order->labors()->createMany($jobTypes->map(fn (JobType $jobType): array => ['job_type_id' => $jobType->id, 'applied_rate' => $jobType->flat_rate])->all());

        ActivityLog::record($order, ActivityActionEnum::Create);

        return $order;
    }

    /** Rama de garantía: atiende la agencia; no hay orden interna ni inventario. */
    public function registerWarranty(array $payload, User $mechanic, Carbon $at): ServiceRequest
    {
        $data = $this->validate($payload, [
            'agency' => ['required', 'string', 'max:150'],
            'date' => ['required', 'date', 'before_or_equal:tomorrow'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'details' => ['nullable', 'string', 'max:5000'],
        ]);
        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

        $this->ensure($vehicle->isUnderWarranty($data['km'], $at), __('The vehicle is no longer under warranty.'));

        $request = $this->createRequest($data, $vehicle, $mechanic, $at, true);
        $request->externalService()->create([
            'agency' => $data['agency'],
            'date' => $data['date'],
            'cost' => $data['cost'] ?? null,
            'details' => $data['details'] ?? null,
        ]);

        ActivityLog::record($request, ActivityActionEnum::Create);

        return $request;
    }

    /** Pide a un supervisor trabajar internamente un equipo en garantía. */
    public function requestWarrantyWork(array $payload, User $mechanic, Carbon $at): void
    {
        $data = Validator::make($payload, [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'reason' => ['required', 'string', 'max:500'],
        ])->validate();
        $vehicle = Vehicle::query()->lockForUpdate()->findOrFail($data['vehicle_id']);

        $this->ensure($vehicle->isUnderWarranty($vehicle->current_km, $at), __('The vehicle is no longer under warranty.'));
        $this->ensure(
            ! $vehicle->warrantyApprovals()->where(fn ($query) => $query->where('status', ApprovalStatusEnum::Pending)->orWhere(fn ($query) => $query->available()))->exists(),
            __('There is already a request for this equipment.'),
        );

        $approval = $vehicle->warrantyApprovals()->create(['requested_by_id' => $mechanic->id, 'status' => ApprovalStatusEnum::Pending, 'reason' => $data['reason'], 'requested_at' => $at]);

        ActivityLog::record($approval, ActivityActionEnum::Create);
        $this->notifier->raise(AlertTypeEnum::WarrantyWorkPending, $approval, __(':user asks to work on :plate under warranty: :reason', ['user' => $mechanic->name, 'plate' => $vehicle->plate, 'reason' => $data['reason']]));
    }

    public function start(ServiceOrder $order, Carbon $at): void
    {
        $this->ensureStatus($order, ServiceOrderStatusEnum::Open);
        $this->control->ensureChecklist($order, CheckStageEnum::CheckIn);
        $order->update(['status' => ServiceOrderStatusEnum::InProgress, 'started_at' => $at]);
    }

    public function pause(ServiceOrder $order, Carbon $at, array $payload): void
    {
        $this->ensureStatus($order, ServiceOrderStatusEnum::InProgress);
        $reason = Validator::make($payload, ['reason' => ['required', 'string', 'max:500']])->validate()['reason'];

        $this->tasks->closeAll($order, $at, TaskSessionEndEnum::Paused, $reason);
        $order->pauses()->create(['reason' => $reason, 'started_at' => $at]);
        $order->update(['status' => ServiceOrderStatusEnum::Paused]);
    }

    public function resume(ServiceOrder $order, Carbon $at): void
    {
        $this->ensureStatus($order, ServiceOrderStatusEnum::Paused);
        $order->pauses()->whereNull('finished_at')->update(['finished_at' => $at]);
        $order->update(['status' => ServiceOrderStatusEnum::InProgress]);
    }

    /** Detiene el cronómetro. El cierre formal es un paso posterior. */
    public function finish(ServiceOrder $order, Carbon $at): void
    {
        $this->ensureStatus($order, ServiceOrderStatusEnum::InProgress);
        $this->ensure($order->finished_at === null && $at->greaterThanOrEqualTo($order->started_at), __('The order status does not allow this action.'));

        $this->ensure(! $order->labors()->where('status', '!=', TaskStatusEnum::Done)->exists(), __('Mark every task as done before finishing.'));
        $this->tasks->closeAll($order, $at, TaskSessionEndEnum::Done);

        $paused = $order->pauses()->get()->sum(fn ($pause): float => $pause->started_at->diffInSeconds($pause->finished_at ?? $at));

        $minutes = max(0, (int) round(($order->started_at->diffInSeconds($at) - $paused) / 60));
        // La tarifa queda copiada: un cambio posterior no altera órdenes ya hechas.
        $hourly = $order->serviceRequest->mechanic->hourly_cost;

        $order->update([
            'finished_at' => $at,
            'net_minutes' => $minutes,
            'hourly_cost_applied' => $hourly,
            'internal_labor_cost' => $this->laborCost($order, $minutes, $hourly),
        ]);
    }

    /** Con tramos por mecánico, cada uno cuesta a su propia tarifa; sin ellos, el tiempo neto a la del mecánico principal. */
    private function laborCost(ServiceOrder $order, int $minutes, ?string $hourly): ?float
    {
        $sessions = ServiceOrderTaskSession::with('user')->whereIn('service_order_labor_id', $order->labors()->select('id'))->get();

        if ($sessions->isEmpty() || $sessions->every(fn (ServiceOrderTaskSession $session): bool => $session->user->hourly_cost === null)) {
            return $hourly === null ? null : round($minutes / 60 * (float) $hourly, 2);
        }

        return round($sessions->sum(fn (ServiceOrderTaskSession $session): float => $session->minutes() / 60 * (float) $session->user->hourly_cost), 2);
    }

    /**
     * Salida de material por repuesto y cantidad: el sistema consume primero la capa de entrada más antigua (FIFO)
     * y cada línea queda con el costo de la capa de la que salió. Se permite dejar el stock negativo (decisión del negocio).
     */
    public function issueMaterial(ServiceOrder $order, Carbon $at, array $payload): void
    {
        $this->ensureWorkable($order);
        $data = Validator::make($payload, [
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'position' => ['nullable', 'string', 'max:60'],
        ])->validate();
        $quantity = number_format((float) $data['quantity'], 3, '.', '');
        $item = Item::findOrFail($data['item_id']);

        $stocks = Stock::query()->with('batch')->where(['workshop_id' => $order->workshop_id, 'company_id' => $order->company_id])
            ->whereHas('batch.purchaseOrderLine', fn ($query) => $query->where('item_id', $item->id))
            ->orderBy('batch_id')->lockForUpdate()->get();

        $this->ensure($stocks->isNotEmpty(), __('That item has no stock in the workshop and company of the order.'));
        $before = $stocks->reduce(fn (string $total, Stock $stock): string => bcadd($total, $stock->available_quantity, 3), '0.000');

        $issue = $order->materialIssues()->create(['date' => $at]);
        $pending = $quantity;
        $cost = '0';

        foreach ($stocks->where('available_quantity', '>', 0) as $stock) {
            if (bccomp($pending, '0', 3) <= 0) {
                break;
            }

            $taken = bccomp($stock->available_quantity, $pending, 3) >= 0 ? $pending : $stock->available_quantity;
            $cost = bcadd($cost, $this->takeFromLayer($issue, $stock, $taken, $item, $data['position'] ?? null), 5);
            $pending = bcsub($pending, $taken, 3);
        }

        // Lo que ninguna capa cubre se carga a la más reciente, que queda en negativo.
        if (bccomp($pending, '0', 3) > 0) {
            $cost = bcadd($cost, $this->takeFromLayer($issue, $stocks->last(), $pending, $item, $data['position'] ?? null), 5);
        }

        // Avisa una vez, cuando el repuesto se agota o queda en negativo en ese taller.
        if (bccomp($before, '0', 3) === 1 && bccomp(bcsub($before, $quantity, 3), '0', 3) <= 0) {
            $this->notifier->raise(AlertTypeEnum::StockDepleted, $item, __(':item is out of stock in :workshop: :quantity.', [
                'item' => $item->name, 'workshop' => $order->workshop->name, 'quantity' => (float) bcsub($before, $quantity, 3),
            ]));
        }

        $order->update(['total_cost' => bcadd($order->total_cost, $cost, 2)]);
    }

    /** Descuenta de una capa y deja la línea de salida con el costo de esa capa. Devuelve el costo de la línea. */
    private function takeFromLayer(MaterialIssue $issue, Stock $stock, string $quantity, Item $item, ?string $position): string
    {
        $stock->update(['available_quantity' => bcsub($stock->available_quantity, $quantity, 3)]);

        $issue->materialIssueLines()->create([
            'batch_id' => $stock->batch_id,
            'quantity' => $quantity,
            'unit_cost' => $stock->batch->actual_unit_cost,
            'margin_percent' => $item->salesMargin(),
            'position' => $position,
        ]);

        return bcmul($quantity, $stock->batch->actual_unit_cost, 5);
    }

    /** Insumo que trae el cliente: no descuenta stock ni suma al costo; solo queda en el historial del equipo. */
    public function registerCustomerPart(ServiceOrder $order, User $mechanic, Carbon $at, array $payload): void
    {
        $this->ensureWorkable($order);
        $data = Validator::make($payload, [
            'part_description' => ['required', 'string', 'max:150'],
            'part_quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'part_unit' => ['nullable', 'string', 'max:20'],
        ])->validate();

        $order->customerParts()->create([
            'description' => $data['part_description'],
            'quantity' => number_format((float) $data['part_quantity'], 3, '.', ''),
            'unit' => $data['part_unit'] ?? null,
            'registered_by_id' => $mechanic->id,
            'registered_at' => $at,
        ]);
    }

    /** Gasto de terceros: queda pendiente y no suma hasta que se apruebe. */
    public function registerExpense(ServiceOrder $order, User $mechanic, Carbon $at, array $payload): void
    {
        $this->ensureWorkable($order);
        $data = Validator::make($payload, [
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'invoice_number' => ['nullable', 'string', 'max:60'],
        ])->validate();

        // Desde el monto configurado requiere aprobación; lo menor se aprueba solo.
        $pending = (float) $data['amount'] >= (float) SystemSetting::find('expense_approval_amount')?->value;
        $expense = $order->externalExpenses()->create([
            ...$data,
            'file_url' => isset($payload['image']) ? $this->control->storeImage("service-orders/{$order->id}", $payload['image']) : null,
            'disk' => config('filesystems.uploads_disk'),
            'registered_by_id' => $mechanic->id,
            'status' => $pending ? ExpenseStatusEnum::Pending : ExpenseStatusEnum::Approved,
            'registered_at' => $at,
            'resolved_at' => $pending ? null : now(),
        ]);

        if (! $pending) {
            $order->update(['total_cost' => bcadd($order->total_cost, $expense->amount, 2)]);

            return;
        }

        $this->notifier->raise(AlertTypeEnum::ExpensePending, $expense, "{$mechanic->name}: {$expense->description} ({$expense->amount})");
    }

    /** Cierre formal: programa las alertas de las piezas instaladas. */
    public function close(ServiceOrder $order, Carbon $at, array $payload = [], ?User $user = null): void
    {
        $data = Validator::make($payload, ['delivered_to' => ['nullable', 'string', 'max:150']])->validate();

        $this->ensure($order->finished_at !== null && $order->status === ServiceOrderStatusEnum::InProgress, __('The order status does not allow this action.'));
        $this->control->ensureChecklist($order, CheckStageEnum::CheckOut);
        $this->control->ensureEvidence($order);
        $this->control->ensureSignature($order);
        $this->ensure(! $order->voids()->where('status', VoidStatusEnum::Requested)->exists(), __('This order already has a pending void request.'));
        $order->update(['status' => ServiceOrderStatusEnum::PendingApproval, 'delivered_to' => $data['delivered_to'] ?? null, 'submitted_at' => $at, 'submitted_by_id' => $user?->id]);

        ActivityLog::record($order, ActivityActionEnum::Update, null, ['status' => $order->status->value]);
        $this->notifier->raise(AlertTypeEnum::OrderPendingApproval, $order, __('Order :number (:plate) is waiting for approval.', ['number' => $order->number, 'plate' => $order->serviceRequest->vehicle->plate]));
    }

    /** Visto bueno del supervisor: aquí se cierra la orden y se programan las alertas de lo instalado. */
    public function approve(ServiceOrder $order, User $supervisor, Carbon $at, ?string $notes = null): void
    {
        $this->ensure($order->status === ServiceOrderStatusEnum::PendingApproval, __('The order status does not allow this action.'));

        $this->links->apply($order->serviceRequest);
        $order->update(['status' => ServiceOrderStatusEnum::Closed, 'approved_at' => $at, 'approved_by_id' => $supervisor->id]);
        $order->reviews()->create(['user_id' => $supervisor->id, 'decision' => ReviewDecisionEnum::Approved, 'notes' => $notes, 'created_at' => $at]);
        $lines = $this->installedLines($order);
        $this->closeReplacedPartAlerts($order, $lines);
        $this->schedulePartAlerts($order, $lines, $at);
        $this->maintenance->complete($order, $at);

        ActivityLog::record($order, ActivityActionEnum::Approve, null, ['status' => $order->status->value]);
        $this->notifier->raise(AlertTypeEnum::OrderReviewed, $order, __('Order :number was approved.', ['number' => $order->number]), $order->serviceRequest->mechanic);
    }

    /** La orden vuelve al mecánico, en pausa, para que corrija; esa espera no cuenta como tiempo de trabajo. */
    public function returnForRework(ServiceOrder $order, User $supervisor, Carbon $at, string $notes): void
    {
        $this->ensure($order->status === ServiceOrderStatusEnum::PendingApproval, __('The order status does not allow this action.'));

        $order->update(['status' => ServiceOrderStatusEnum::Paused, 'finished_at' => null, 'submitted_at' => null, 'submitted_by_id' => null]);
        $order->pauses()->create(['reason' => __('Returned by the supervisor').': '.$notes, 'started_at' => $at]);
        $order->reviews()->create(['user_id' => $supervisor->id, 'decision' => ReviewDecisionEnum::Returned, 'notes' => $notes, 'created_at' => $at]);

        ActivityLog::record($order, ActivityActionEnum::Reject, null, ['status' => $order->status->value, 'notes' => $notes]);
        $this->notifier->raise(AlertTypeEnum::OrderReviewed, $order, __('Order :number was returned: :notes', ['number' => $order->number, 'notes' => $notes]), $order->serviceRequest->mechanic);
    }

    /** Lo devuelto por completo no quedó instalado. */
    private function installedLines(ServiceOrder $order): Collection
    {
        return MaterialIssueLine::with(['batch.purchaseOrderLine.item', 'materialReturnLines'])
            ->whereHas('materialIssue', fn ($query) => $query->where('service_order_id', $order->id))->get()
            ->filter(fn (MaterialIssueLine $line): bool => (float) $line->materialReturnLines->sum('quantity') < (float) $line->quantity);
    }

    /** Al cambiar una pieza se atiende la alerta de la anterior (mismo repuesto y posición). */
    private function closeReplacedPartAlerts(ServiceOrder $order, Collection $lines): void
    {
        $key = fn (MaterialIssueLine $line): string => $line->batch->purchaseOrderLine->item->id.'|'.str($line->position)->lower()->trim();
        $installed = $lines->map($key)->all();

        PartAlert::with(['alert', 'materialIssueLine.batch.purchaseOrderLine.item'])
            ->where('vehicle_id', $order->serviceRequest->vehicle_id)
            ->whereHas('alert', fn ($query) => $query->whereIn('status', [AlertStatusEnum::Scheduled, AlertStatusEnum::Triggered]))->get()
            ->filter(fn (PartAlert $partAlert): bool => in_array($key($partAlert->materialIssueLine), $installed, true))
            ->each(fn (PartAlert $partAlert) => $partAlert->alert->update([
                'status' => AlertStatusEnum::Handled,
                'handled_at' => now(),
                'handled_by' => $order->serviceRequest->mechanic_id,
            ]));
    }

    private function schedulePartAlerts(ServiceOrder $order, Collection $lines, Carbon $at): void
    {
        $type = $this->notifier->type(AlertTypeEnum::PartReplacement);

        if ($type->active === false) {
            return;
        }

        $request = $order->serviceRequest;

        foreach ($lines as $line) {
            $item = $line->batch->purchaseOrderLine->item;

            // La vida útil en km solo aplica a equipos con odómetro.
            $lifespanKm = $request->vehicle->meter_type === MeterTypeEnum::Km ? $item->lifespan_km : null;

            if ($item->type !== ItemTypeEnum::Part || (! $lifespanKm && ! $item->lifespan_days)) {
                continue;
            }

            $daily = (float) $request->vehicle->average_daily_km;
            $days = collect([
                $item->lifespan_days,
                $lifespanKm && $daily > 0 ? (int) floor($lifespanKm / $daily) : null,
            ])->filter()->min();
            $dueOn = $days ? $at->copy()->addDays($days) : null;

            $alert = Alert::create([
                'alert_type_id' => $type->id,
                'entity' => 'vehicles',
                'entity_id' => $request->vehicle_id,
                'message' => str(__('Replace :part on :plate', ['part' => $item->name, 'plate' => $request->vehicle->plate]))->limit(497)->value(),
                'due_on' => $dueOn,
                'notify_on' => $dueOn?->copy()->subDays($item->warning_days ?? $type->lead_days),
                'status' => AlertStatusEnum::Scheduled,
                'created_on' => now(),
            ]);

            $alert->partAlert()->create([
                'vehicle_id' => $request->vehicle_id,
                'material_issue_line_id' => $line->id,
                'installed_on' => $at,
                'base_km' => $request->mileage,
                'target_km' => $lifespanKm ? $request->mileage + $lifespanKm : null,
                'criterion' => match (true) {
                    $lifespanKm && $item->lifespan_days => PartAlertCriterionEnum::Both,
                    (bool) $lifespanKm => PartAlertCriterionEnum::Mileage,
                    default => PartAlertCriterionEnum::Days,
                },
            ]);
        }
    }

    private function ensureWorkable(ServiceOrder $order): void
    {
        $this->ensure(
            in_array($order->status, [ServiceOrderStatusEnum::InProgress, ServiceOrderStatusEnum::Paused], true),
            __('The order status does not allow this action.'),
        );
    }

    private function createRequest(array $data, Vehicle $vehicle, User $mechanic, Carbon $at, bool $underWarranty): ServiceRequest
    {
        return $vehicle->serviceRequests()->create([
            'mechanic_id' => $mechanic->id,
            'type' => $data['type'],
            'mileage' => $data['km'],
            'under_warranty' => $underWarranty,
            'date' => $at,
            'linked_vehicle_id' => ServiceRequestTypeEnum::from($data['type'])->isLink() ? ($data['linked_vehicle_id'] ?? null) : null,
        ]);
    }

    private function validate(array $payload, array $rules): array
    {
        return Validator::make($payload, $rules + [
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'type' => ['required', Rule::enum(ServiceRequestTypeEnum::class)],
            'km' => ['required', 'integer', 'min:0', 'max:4000000000'],
        ])->validate();
    }

    private function ensureStatus(ServiceOrder $order, ServiceOrderStatusEnum $status): void
    {
        $this->ensure($order->status === $status && $order->finished_at === null, __('The order status does not allow this action.'));
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
