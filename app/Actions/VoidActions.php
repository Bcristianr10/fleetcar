<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertStatusEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\ReturnConditionEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\VoidStatusEnum;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\MaterialIssueLine;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderVoid;
use App\Models\Stock;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Anulación de órdenes y devolución de material (flujo 8). */
class VoidActions
{
    public function __construct(private Notifier $notifier) {}

    /** Se llama dentro de la transacción de sincronización. */
    public function request(ServiceOrder $order, User $mechanic, CarbonInterface $at, array $payload): void
    {
        $reason = Validator::make($payload, ['reason' => ['required', 'string', 'max:500']])->validate()['reason'];
        $this->ensureNotFinal($order);
        $this->ensure(! $order->voids()->where('status', VoidStatusEnum::Requested)->exists(), __('This order already has a pending void request.'));

        $void = $order->voids()->create(['requested_by_id' => $mechanic->id, 'reason' => $reason, 'status' => VoidStatusEnum::Requested, 'requested_at' => $at]);

        ActivityLog::record($void, ActivityActionEnum::Create);
        $this->notifier->raise(AlertTypeEnum::VoidPending, $void, __(':user asks to void order #:id: :reason', ['user' => $mechanic->name, 'id' => $order->id, 'reason' => $reason]));
    }

    /** Devolución que registra el mecánico. */
    public function returnMaterial(ServiceOrder $order, User $user, CarbonInterface $at, array $payload): void
    {
        $data = Validator::make($payload, [
            'line_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'condition' => ['required', Rule::enum(ReturnConditionEnum::class)],
            'reason' => ['required', 'string', 'max:500'],
        ])->validate();
        $this->ensureNotFinal($order);

        $this->register($order, $user, $at, $data['reason'], [[
            'line_id' => (int) $data['line_id'],
            'quantity' => number_format((float) $data['quantity'], 3, '.', ''),
            'condition' => ReturnConditionEnum::from($data['condition']),
        ]]);
    }

    /**
     * El aprobador autoriza: decide el destino del material sin devolver y la orden queda anulada.
     *
     * @param  array<int, string>  $conditions  Destino por línea de salida.
     */
    public function authorize(ServiceOrderVoid $void, User $approver, array $conditions): void
    {
        DB::transaction(function () use ($void, $approver, $conditions): void {
            [$void, $order] = $this->lockPending($void);
            $this->ensureNotFinal($order);

            $lines = $this->outstanding($order)->map(function (MaterialIssueLine $line) use ($conditions): array {
                $condition = ReturnConditionEnum::tryFrom($conditions[$line->id] ?? '');
                $this->ensure($condition !== null, __('Choose what happens with every material.'));

                return ['line_id' => $line->id, 'quantity' => $line->outstanding, 'condition' => $condition];
            });

            if ($lines->isNotEmpty()) {
                $this->register($order, $approver, now(), $void->reason, $lines->all());
            }

            $void->update(['status' => VoidStatusEnum::Authorized, 'authorized_by_id' => $approver->id, 'resolved_at' => now()]);
            $order->pauses()->whereNull('finished_at')->update(['finished_at' => now()]);
            $order->externalExpenses()->where('status', ExpenseStatusEnum::Pending)
                ->update(['status' => ExpenseStatusEnum::Rejected, 'resolved_by_id' => $approver->id, 'resolved_at' => now()]);
            $old = ['status' => $order->status->value];
            $order->update(['status' => ServiceOrderStatusEnum::Voided]);

            Alert::whereIn('status', [AlertStatusEnum::Scheduled, AlertStatusEnum::Triggered])
                ->whereHas('partAlert.materialIssueLine.materialIssue', fn ($query) => $query->where('service_order_id', $order->id))
                ->update(['status' => AlertStatusEnum::Cancelled]);

            ActivityLog::record($order, ActivityActionEnum::Void, $old, ['status' => $order->status->value, 'reason' => $void->reason]);
            $this->notifyResolution($void, $order);
        });
    }

    public function reject(ServiceOrderVoid $void, User $approver, string $reason): void
    {
        DB::transaction(function () use ($void, $approver, $reason): void {
            [$void, $order] = $this->lockPending($void);
            $void->update(['status' => VoidStatusEnum::Rejected, 'authorized_by_id' => $approver->id, 'resolved_at' => now(), 'rejection_reason' => $reason]);

            ActivityLog::record($void, ActivityActionEnum::Reject);
            $this->notifyResolution($void, $order);
        });
    }

    /**
     * Líneas de salida con material sin devolver; `outstanding` es la cantidad pendiente.
     *
     * @return Collection<int, MaterialIssueLine>
     */
    public function outstanding(ServiceOrder $order): Collection
    {
        return MaterialIssueLine::with(['batch.purchaseOrderLine.item', 'materialReturnLines'])
            ->whereHas('materialIssue', fn ($query) => $query->where('service_order_id', $order->id))->get()
            ->each(fn (MaterialIssueLine $line) => $line->outstanding = $line->materialReturnLines
                ->reduce(fn (string $left, $returned): string => bcsub($left, $returned->quantity, 3), $line->quantity))
            ->filter(fn (MaterialIssueLine $line): bool => bccomp($line->outstanding, '0', 3) === 1)
            ->values();
    }

    /**
     * Lo bueno vuelve al lote y descuenta el costo; lo dañado queda como merma.
     *
     * @param  list<array{line_id: int, quantity: string, condition: ReturnConditionEnum}>  $lines
     */
    private function register(ServiceOrder $order, User $user, CarbonInterface $at, string $reason, array $lines): void
    {
        $outstanding = $this->outstanding($order)->keyBy('id');
        $return = $order->materialReturns()->create(['user_id' => $user->id, 'reason' => $reason, 'date' => $at]);
        $cost = $order->total_cost;

        foreach ($lines as ['line_id' => $lineId, 'quantity' => $quantity, 'condition' => $condition]) {
            $line = $outstanding->get($lineId);
            $this->ensure($line !== null && bccomp($quantity, $line->outstanding, 3) <= 0, __('You cannot return more than what was issued.'));

            $return->materialReturnLines()->create(['material_issue_line_id' => $line->id, 'quantity' => $quantity, 'status' => $condition]);

            if ($condition !== ReturnConditionEnum::Good) {
                continue;
            }

            $stock = Stock::query()->where(['batch_id' => $line->batch_id, 'workshop_id' => $order->workshop_id, 'company_id' => $order->company_id])->lockForUpdate()->firstOrFail();
            $stock->update(['available_quantity' => bcadd($stock->available_quantity, $quantity, 3)]);
            $cost = bcsub($cost, bcmul($quantity, $line->unit_cost, 5), 2);
        }

        $order->update(['total_cost' => $cost]);
        ActivityLog::record($return, ActivityActionEnum::Create);
    }

    /** @return array{ServiceOrderVoid, ServiceOrder} */
    private function lockPending(ServiceOrderVoid $void): array
    {
        $order = ServiceOrder::query()->lockForUpdate()->findOrFail($void->service_order_id);
        $void = ServiceOrderVoid::query()->lockForUpdate()->findOrFail($void->id);

        abort_unless($void->status === VoidStatusEnum::Requested, 409);

        return [$void, $order];
    }

    private function notifyResolution(ServiceOrderVoid $void, ServiceOrder $order): void
    {
        $this->notifier->raise(AlertTypeEnum::VoidResolved, $void, trim(__('The void request of order #:id is now :status.', ['id' => $order->id, 'status' => $void->status->label()]).' '.$void->rejection_reason), $void->requestedBy);
    }

    private function ensureNotFinal(ServiceOrder $order): void
    {
        $this->ensure(! in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), __('The order status does not allow this action.'));
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
