<?php

namespace App\Mcp\Concerns;

use App\Models\ServiceOrder;
use App\Models\User;

trait DescribesServiceOrders
{
    /**
     * Resumen de una orden. Los costos solo los ven quienes los ven en la pantalla web.
     *
     * @return array<string, mixed>
     */
    protected function orderSummary(ServiceOrder $order, User $user): array
    {
        $summary = [
            'number' => $order->number,
            'status' => $order->status->value,
            'type' => $order->serviceRequest->type->value,
            'vehicle' => $order->serviceRequest->vehicle?->plate,
            'vehicle_unit_code' => $order->serviceRequest->vehicle?->unit_code,
            'vehicle_description' => $order->serviceRequest->vehicle?->description,
            'mechanic' => $order->serviceRequest->mechanic?->name,
            'workshop' => $order->workshop?->name,
            'site' => $order->site?->value,
            'under_warranty' => $order->serviceRequest->under_warranty,
            'mileage' => $order->serviceRequest->mileage,
            'requested_at' => $order->serviceRequest->date?->toIso8601String(),
            'started_at' => $order->started_at?->toIso8601String(),
            'finished_at' => $order->finished_at?->toIso8601String(),
            'estimated_minutes' => $order->estimated_minutes,
            'net_minutes' => $order->net_minutes,
            'diagnosis' => $order->diagnosis,
            'notes' => $order->notes,
        ];

        return $user->seesAllServiceOrders() ? $summary + [
            'total_cost' => $order->total_cost,
            'real_cost' => $order->real_cost,
            'rescue_amount' => $order->rescue_amount,
        ] : $summary;
    }

    /** El número visible es la fecha (aaaammdd) seguida del id; también se acepta solo el id. */
    protected function orderIdFromNumber(string $number): ?int
    {
        $digits = preg_replace('/\D/', '', $number);

        return match (true) {
            $digits === '' => null,
            strlen($digits) > 8 => (int) substr($digits, 8),
            default => (int) $digits,
        };
    }
}
