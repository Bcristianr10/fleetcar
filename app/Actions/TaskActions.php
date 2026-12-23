<?php

namespace App\Actions;

use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\TaskSessionEndEnum;
use App\Enums\TaskStatusEnum;
use App\Models\JobType;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderLabor;
use App\Models\ServiceOrderTaskSession;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Tareas de la orden y tiempo real de cada mecánico en ellas.
 * Siempre se llaman dentro de una transacción.
 */
class TaskActions
{
    /** Empieza o toma la tarea; si otro mecánico la tenía abierta, queda registrado el relevo. */
    public function start(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $this->ensureWorking($order);
        $labor = $this->labor($order, $payload);
        $this->ensure($labor->status !== TaskStatusEnum::Done, __('That task is already done.'));
        $user = $this->doer($order, $user, $payload);

        $this->closeSessions($labor->sessions()->whereNull('ended_at')->where('user_id', '!=', $user->id), $at, TaskSessionEndEnum::HandedOff);
        // Cada mecánico trabaja en una tarea a la vez.
        $this->closeSessions(ServiceOrderTaskSession::whereNull('ended_at')->where('user_id', $user->id)->whereIn('service_order_labor_id', $order->labors()->select('id')), $at, TaskSessionEndEnum::Paused);

        $labor->sessions()->create(['user_id' => $user->id, 'started_at' => $at]);
        $this->refresh($order);
    }

    public function pause(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $this->ensureWorking($order);
        $labor = $this->labor($order, $payload);
        $reason = Validator::make($payload, ['reason' => ['required', 'string', 'max:500']])->validate()['reason'];

        $this->closeSessions($labor->sessions()->whereNull('ended_at')->where('user_id', $user->id), $at, TaskSessionEndEnum::Paused, $reason);
        $this->refresh($order);
    }

    public function complete(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $this->ensureWorking($order);
        $labor = $this->labor($order, $payload);
        $user = $this->doer($order, $user, $payload);

        $this->closeSessions($labor->sessions()->whereNull('ended_at'), $at, TaskSessionEndEnum::Done);
        $labor->update(['status' => TaskStatusEnum::Done, 'completed_at' => $at, 'completed_by_id' => $user->id]);
    }

    /** Trabajo nuevo con la orden ya iniciada; suma su tarifa y su tiempo estimado. */
    public function add(ServiceOrder $order, User $user, Carbon $at, array $payload): void
    {
        $this->ensureWorking($order);
        $data = Validator::make($payload, [
            'job_type_id' => ['required', 'integer', 'exists:job_types,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();
        $jobType = JobType::findOrFail($data['job_type_id']);

        $order->labors()->create([
            'job_type_id' => $jobType->id,
            'applied_rate' => $jobType->flat_rate,
            'note' => $data['note'] ?? null,
            'added_by_id' => $user->id,
            'added_during_progress' => true,
        ]);
        $order->update([
            'total_cost' => bcadd($order->total_cost, $jobType->flat_rate, 2),
            'estimated_minutes' => ($order->estimated_minutes ?? 0) + ($jobType->estimated_duration_minutes ?? 0),
        ]);
    }

    /** Cierra todo tramo abierto de la orden (al pausarla o terminarla). */
    public function closeAll(ServiceOrder $order, Carbon $at, TaskSessionEndEnum $kind, ?string $reason = null): void
    {
        $this->closeSessions(ServiceOrderTaskSession::whereNull('ended_at')->whereIn('service_order_labor_id', $order->labors()->select('id')), $at, $kind, $reason);
        $this->refresh($order);
    }

    private function closeSessions($query, Carbon $at, TaskSessionEndEnum $kind, ?string $reason = null): void
    {
        $query->update(['ended_at' => $at, 'end_kind' => $kind, 'pause_reason' => $reason]);
    }

    /** El estado de cada tarea sale de sus tramos: abierto, detenido o sin empezar. */
    private function refresh(ServiceOrder $order): void
    {
        $order->labors()->where('status', '!=', TaskStatusEnum::Done)->with('sessions')->get()->each(fn (ServiceOrderLabor $labor) => $labor->update(['status' => match (true) {
            $labor->sessions->contains(fn (ServiceOrderTaskSession $session): bool => $session->ended_at === null) => TaskStatusEnum::InProgress,
            $labor->sessions->isNotEmpty() => TaskStatusEnum::Paused,
            default => TaskStatusEnum::Pending,
        }]));
    }

    /** Quien registra puede indicar cuál de los mecánicos de la orden hizo el trabajo; por defecto, él mismo. */
    private function doer(ServiceOrder $order, User $user, array $payload): User
    {
        $id = $payload['mechanic_id'] ?? null;

        if (! $id || (int) $id === $user->id) {
            return $user;
        }

        $doer = User::role(RolesEnum::Mechanic->value)->where('active', true)->whereHas('workshops', fn ($query) => $query->whereKey($order->workshop_id))->find($id)
            ?? throw ValidationException::withMessages(['operation' => __('That mechanic does not belong to this workshop.')]);

        // Elegirlo en un trabajo también lo suma a la orden.
        $order->assignedMechanics()->syncWithoutDetaching([$doer->id => ['assigned_by_id' => $user->id, 'assigned_at' => now()]]);

        return $doer;
    }

    private function labor(ServiceOrder $order, array $payload): ServiceOrderLabor
    {
        return $order->labors()->lockForUpdate()->find($payload['labor_id'] ?? null)
            ?? throw ValidationException::withMessages(['operation' => __('The task was not found.')]);
    }

    private function ensureWorking(ServiceOrder $order): void
    {
        throw_unless($order->status === ServiceOrderStatusEnum::InProgress && $order->finished_at === null, ValidationException::withMessages(['operation' => __('The order status does not allow this action.')]));
    }

    private function ensure(bool $condition, string $message): void
    {
        throw_unless($condition, ValidationException::withMessages(['operation' => $message]));
    }
}
