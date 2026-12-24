<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ApprovalStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderTakeoverRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Solicitud de un mecánico para tomar y seguir una orden de otro. */
class TakeoverActions
{
    public function __construct(private Notifier $notifier) {}

    /** @param array<string, mixed> $payload */
    public function request(User $user, array $payload): void
    {
        $data = Validator::make($payload, ['order_id' => ['required', 'integer'], 'note' => ['nullable', 'string', 'max:500']])->validate();
        $order = ServiceOrder::with('serviceRequest.vehicle')->find($data['order_id']);

        $this->ensure($order !== null && ! in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), __('The service order was not found.'));
        $this->ensure($user->workshops()->whereKey($order->workshop_id)->exists(), __('That order belongs to another workshop.'));
        $this->ensure($order->serviceRequest->mechanic_id !== $user->id && ! $order->assignedMechanics()->whereKey($user->id)->exists(), __('You are already on this order.'));

        if ($order->takeoverRequests()->where(['user_id' => $user->id, 'status' => ApprovalStatusEnum::Pending])->exists()) {
            return;
        }

        $request = $order->takeoverRequests()->create(['user_id' => $user->id, 'note' => $data['note'] ?? null]);

        ActivityLog::record($order, ActivityActionEnum::Create, null, ['takeover_request_id' => $request->id, 'user_id' => $user->id]);
        $this->notifier->raise(AlertTypeEnum::TakeoverPending, $order, __(':user asks to join order :number (:plate).', ['user' => $user->name, 'number' => $order->number, 'plate' => $order->serviceRequest->vehicle->plate]));
    }

    /** Aprobar suma al mecánico a la orden; rechazar solo cierra la solicitud. */
    public function resolve(ServiceOrderTakeoverRequest $request, User $supervisor, bool $approve, ?string $note = null): void
    {
        $this->ensure($request->status === ApprovalStatusEnum::Pending, __('This request was already resolved.'));

        DB::transaction(function () use ($request, $supervisor, $approve, $note): void {
            $order = $request->serviceOrder;

            $request->update(['status' => $approve ? ApprovalStatusEnum::Approved : ApprovalStatusEnum::Rejected, 'resolved_by_id' => $supervisor->id, 'resolved_at' => now(), 'resolution_note' => $note]);

            if ($approve) {
                $order->assignedMechanics()->syncWithoutDetaching([$request->user_id => ['assigned_by_id' => $supervisor->id, 'assigned_at' => now()]]);
            }

            ActivityLog::record($order, ActivityActionEnum::Update, ['takeover_request_id' => $request->id], ['status' => $request->status->value]);
            $this->notifier->raise(AlertTypeEnum::TakeoverResolved, $order, $approve
                ? __('You were added to order :number.', ['number' => $order->number])
                : __('Your request to join order :number was rejected.', ['number' => $order->number]).($note ? " {$note}" : ''), $request->user);
        });
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
