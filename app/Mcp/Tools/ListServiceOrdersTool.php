<?php

namespace App\Mcp\Tools;

use App\Enums\PermissionsEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Mcp\Concerns\MatchesText;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists service orders (maintenance jobs) with status, type, vehicle, mechanic, workshop and times. Without a status it returns only the orders still active (open, in progress, paused or pending approval). Mechanics only see their own orders. Costs are not included. Searches ignore case, accents and plurals. Read-only.')]
#[IsReadOnly]
class ListServiceOrdersTool extends Tool
{
    use MatchesText;

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user?->active || ! $user->can(PermissionsEnum::ViewServiceOrders->value)) {
            return Response::error(__('You do not have permission to view the service orders.'));
        }

        try {
            $data = $request->validate([
                'status' => ['nullable', 'string', 'max:50'],
                'type' => ['nullable', 'string', 'max:50'],
                'vehicle' => ['nullable', 'string', 'max:100'],
                'mechanic' => ['nullable', 'string', 'max:100'],
                'workshop' => ['nullable', 'string', 'max:100'],
                'days' => ['nullable', 'integer', 'min:1', 'max:365'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            ]);
        } catch (ValidationException $exception) {
            return Response::error('Invalid parameters: '.implode(' ', $exception->validator->errors()->all()));
        }

        $status = $this->enumValue($data['status'] ?? null, ServiceOrderStatusEnum::class, [
            'ABIERT' => 'OPEN', 'PROGRES' => 'IN_PROGRESS', 'CURSO' => 'IN_PROGRESS', 'ACTIV' => 'IN_PROGRESS', 'PAUS' => 'PAUSED', 'PEND' => 'PENDING_APPROVAL', 'APROB' => 'PENDING_APPROVAL', 'REVIS' => 'PENDING_APPROVAL', 'CERRAD' => 'CLOSED', 'FINALIZ' => 'CLOSED', 'TERMINAD' => 'CLOSED', 'ANULAD' => 'VOIDED',
        ]);
        $type = $this->enumValue($data['type'] ?? null, ServiceRequestTypeEnum::class, [
            'PREVENT' => 'PREVENTIVE', 'CORRECT' => 'CORRECTIVE', 'ASOCI' => 'ATTACH', 'SEPAR' => 'DETACH',
        ]);

        if (($data['status'] ?? null) && ! $status || ($data['type'] ?? null) && ! $type) {
            return Response::error('Invalid status or type. Valid statuses: '.implode(', ', array_column(ServiceOrderStatusEnum::cases(), 'value')).'. Valid types: '.implode(', ', array_column(ServiceRequestTypeEnum::cases(), 'value')).'.');
        }

        $vehicleIds = $this->matchingIds(Vehicle::class, ['plate', 'unit_code', 'description'], $data['vehicle'] ?? null);
        $mechanicIds = $this->matchingIds(User::class, ['name'], $data['mechanic'] ?? null);
        $workshopIds = $this->matchingIds(Workshop::class, ['name'], $data['workshop'] ?? null);
        $days = $data['days'] ?? (in_array($status, [ServiceOrderStatusEnum::Closed->value, ServiceOrderStatusEnum::Voided->value], true) ? 30 : null);

        $orders = ServiceOrder::query()->with(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'workshop'])
            ->whereHas('serviceRequest', fn ($serviceRequest) => $serviceRequest->visibleTo($user)
                ->when($type, fn ($query, string $type) => $query->where('type', $type))
                ->when($vehicleIds !== null, fn ($query) => $query->whereIn('vehicle_id', $vehicleIds))
                ->when($mechanicIds !== null, fn ($query) => $query->whereIn('mechanic_id', $mechanicIds))
                ->when($days, fn ($query, int $days) => $query->where('date', '>=', now()->subDays($days))))
            ->when($workshopIds !== null, fn ($query) => $query->whereIn('workshop_id', $workshopIds))
            ->when($status,
                fn ($query, string $status) => $query->where('status', $status),
                fn ($query) => $query->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided]))
            ->latest('id')->limit($data['limit'] ?? 30)->get()
            ->map(fn (ServiceOrder $order): array => [
                'number' => $order->number,
                'status' => $order->status->value,
                'type' => $order->serviceRequest->type->value,
                'vehicle' => $order->serviceRequest->vehicle?->plate,
                'vehicle_unit_code' => $order->serviceRequest->vehicle?->unit_code,
                'vehicle_description' => $order->serviceRequest->vehicle?->description,
                'mechanic' => $order->serviceRequest->mechanic?->name,
                'workshop' => $order->workshop?->name,
                'site' => $order->site?->value,
                'requested_at' => $order->serviceRequest->date?->toIso8601String(),
                'started_at' => $order->started_at?->toIso8601String(),
                'finished_at' => $order->finished_at?->toIso8601String(),
                'estimated_minutes' => $order->estimated_minutes,
                'net_minutes' => $order->net_minutes,
                'diagnosis' => $order->diagnosis,
                'notes' => $order->notes,
            ])->all();

        if ($orders === []) {
            return Response::json([
                'count' => 0,
                'orders' => [],
                'filters_applied' => array_filter($data),
                'message' => 'No service orders matched these filters. Without a status only active orders are listed: retry with status CLOSED or VOIDED to see finished ones, or with a single shorter keyword for the vehicle, mechanic or workshop.',
            ]);
        }

        return Response::json(['count' => count($orders), 'orders' => $orders]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->enum(array_column(ServiceOrderStatusEnum::cases(), 'value'))->description('Order status. Omit it to list only active orders (OPEN, IN_PROGRESS, PAUSED, PENDING_APPROVAL).'),
            'type' => $schema->string()->enum(array_column(ServiceRequestTypeEnum::cases(), 'value'))->description('Kind of service: PREVENTIVE, CORRECTIVE, ATTACH or DETACH.'),
            'vehicle' => $schema->string()->description('Vehicle plate, unit code or description. Part of it is enough.'),
            'mechanic' => $schema->string()->description('Mechanic name. Part of it is enough.'),
            'workshop' => $schema->string()->description('Workshop name. Part of it is enough.'),
            'days' => $schema->integer()->description('Only orders requested in the last N days (default 30 for CLOSED and VOIDED, no limit otherwise).'),
            'limit' => $schema->integer()->description('Maximum number of orders (default 30, max 100).'),
        ];
    }
}
