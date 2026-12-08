<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\PermissionsEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderActions
{
    public function __construct(private Notifier $notifier) {}

    /**
     * Crea una orden, o ajusta una pendiente o rechazada (que vuelve a aprobación).
     *
     * @param  array{supplier_id: int, company_id: int, workshop_id: int, lines: list<array<string, mixed>>}  $data
     */
    public function save(array $data, User $user, ?PurchaseOrder $order = null): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $user, $order): PurchaseOrder {
            $isNew = $order === null;
            $order = $isNew
                ? new PurchaseOrder(['created_by' => $user->id, 'date' => now()])
                : $this->lock($order, [PurchaseOrderStatusEnum::PendingApproval, PurchaseOrderStatusEnum::Rejected]);

            $old = $isNew ? null : $this->snapshot($order);

            $order->fill([
                ...collect($data)->only(['supplier_id', 'company_id', 'workshop_id'])->all(),
                'status' => PurchaseOrderStatusEnum::PendingApproval,
                'approved_by' => null,
                'rejection_reason' => null,
            ])->save();

            $order->purchaseOrderLines()->delete();
            $order->purchaseOrderLines()->createMany($data['lines']);

            ActivityLog::record($order, $isNew ? ActivityActionEnum::Create : ActivityActionEnum::Update, $old, $this->snapshot($order));
            $this->notifier->raise(AlertTypeEnum::PurchasePending, $order, __('Purchase order #:id is waiting for approval.', ['id' => $order->id]));

            return $order;
        });
    }

    public function approve(PurchaseOrder $order, User $user): void
    {
        abort_if(
            $order->created_by === $user->id && ! $user->can(PermissionsEnum::ApproveOwnPurchaseOrders->value),
            403,
            __('You cannot approve your own purchase order.'),
        );

        $this->transition($order, [PurchaseOrderStatusEnum::PendingApproval], ActivityActionEnum::Approve, [
            'status' => PurchaseOrderStatusEnum::Approved,
            'approved_by' => $user->id,
        ]);
    }

    public function reject(PurchaseOrder $order, string $reason): void
    {
        $this->transition($order, [PurchaseOrderStatusEnum::PendingApproval], ActivityActionEnum::Reject, [
            'status' => PurchaseOrderStatusEnum::Rejected,
            'rejection_reason' => $reason,
        ]);
    }

    public function cancel(PurchaseOrder $order): void
    {
        $this->transition($order, [PurchaseOrderStatusEnum::PendingApproval, PurchaseOrderStatusEnum::Rejected], ActivityActionEnum::Void, [
            'status' => PurchaseOrderStatusEnum::Cancelled,
        ]);
    }

    /** El proveedor no entregará el resto: sin recepciones se cancela; con parciales se cierra. */
    public function close(PurchaseOrder $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $locked = $this->lock($order, [PurchaseOrderStatusEnum::Approved, PurchaseOrderStatusEnum::Partial]);
            $old = ['status' => $locked->status->value];
            $locked->update(['status' => $locked->goodsReceipts()->exists() ? PurchaseOrderStatusEnum::Closed : PurchaseOrderStatusEnum::Cancelled]);

            ActivityLog::record($locked, ActivityActionEnum::Update, $old, ['status' => $locked->status->value, 'reason' => $reason]);
        });
    }

    /** @param list<PurchaseOrderStatusEnum> $from */
    private function transition(PurchaseOrder $order, array $from, ActivityActionEnum $action, array $changes): void
    {
        DB::transaction(function () use ($order, $from, $action, $changes): void {
            $locked = $this->lock($order, $from);
            $old = ['status' => $locked->status->value];
            $locked->update($changes);

            ActivityLog::record($locked, $action, $old, ['status' => $locked->status->value]);

            if (in_array($action, [ActivityActionEnum::Approve, ActivityActionEnum::Reject], true)) {
                $this->notifier->raise(AlertTypeEnum::PurchaseResolved, $locked, __('Purchase order #:id is now :status.', ['id' => $locked->id, 'status' => $locked->status->label()]), User::find($locked->created_by));
            }
        });
    }

    /** @param list<PurchaseOrderStatusEnum> $allowed */
    private function lock(PurchaseOrder $order, array $allowed): PurchaseOrder
    {
        $locked = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);

        throw_unless(in_array($locked->status, $allowed, true), ValidationException::withMessages([
            'status' => __('The purchase order status does not allow this action.'),
        ]));

        return $locked;
    }

    private function snapshot(PurchaseOrder $order): array
    {
        return [
            ...$order->only(['supplier_id', 'company_id', 'workshop_id']),
            'status' => $order->status->value,
            'lines' => $order->purchaseOrderLines()->get(['item_id', 'ordered_quantity', 'estimated_cost'])->toArray(),
        ];
    }
}
