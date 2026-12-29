<?php

namespace App\Mcp\Tools;

use App\Enums\PermissionsEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceRequestTypeEnum;
use App\Mcp\Concerns\DescribesServiceOrders;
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

#[Description('Lists service orders (maintenance jobs) with number, status, type, vehicle, mechanic, workshop, times and, only for users allowed to see them, costs. With no filters it returns only active orders (open, in progress, paused or pending approval); when you filter by vehicle or order number it returns orders in any status, including closed ones. Mechanics only see their own orders. For rankings such as the most expensive or longest order use order_by. For the full detail of one order (parts used, labor, pauses, checklists) use get-service-order-tool. Searches ignore case, accents and plurals. Read-only. Keywords (es): ordenes órdenes de servicio, mantenimiento, trabajos, vehículo vehiculo, placa, mecánico mecanico, costos, más costosa, abiertas, cerradas, anuladas.')]
#[IsReadOnly]
class ListServiceOrdersTool extends Tool
{
    use DescribesServiceOrders, MatchesText;

    /** Solo aparece en el catálogo de quien tiene el permiso. */
    public function shouldRegister(): bool
    {
        return (bool) auth()->user()?->can(PermissionsEnum::ViewServiceOrders->value);
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user?->active || ! $user->can(PermissionsEnum::ViewServiceOrders->value)) {
            return Response::error(__('You do not have permission to view the service orders.'));
        }

        try {
            $data = $request->validate([
                'number' => ['nullable', 'string', 'max:30'],
                'status' => ['nullable', 'string', 'max:50'],
                'type' => ['nullable', 'string', 'max:50'],
                'vehicle' => ['nullable', 'string', 'max:100'],
                'mechanic' => ['nullable', 'string', 'max:100'],
                'workshop' => ['nullable', 'string', 'max:100'],
                'from' => ['nullable', 'date_format:Y-m-d'],
                'to' => ['nullable', 'date_format:Y-m-d'],
                'days' => ['nullable', 'integer', 'min:1', 'max:3650'],
                'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
                'order_by' => ['nullable', 'in:newest,total_cost,net_minutes'],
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

        $orderId = filled($data['number'] ?? null) ? $this->orderIdFromNumber($data['number']) : null;
        $vehicleIds = $this->matchingIds(Vehicle::class, ['plate', 'unit_code', 'description'], $data['vehicle'] ?? null);
        $mechanicIds = $this->matchingIds(User::class, ['name'], $data['mechanic'] ?? null);
        $workshopIds = $this->matchingIds(Workshop::class, ['name'], $data['workshop'] ?? null);
        $orderBy = $data['order_by'] ?? 'newest';
        $ranking = $orderBy !== 'newest';

        if ($orderBy === 'total_cost' && ! $user->seesAllServiceOrders()) {
            return Response::error('Costs are not available for this user, so orders cannot be ranked by cost.');
        }

        $anyStatus = $orderId !== null || $vehicleIds !== null || $ranking;

        $matching = fn (bool $dated) => ServiceOrder::query()
            ->whereHas('serviceRequest', fn ($serviceRequest) => $serviceRequest->visibleTo($user)
                ->when($type, fn ($query, string $type) => $query->where('type', $type))
                ->when($vehicleIds !== null, fn ($query) => $query->whereIn('vehicle_id', $vehicleIds))
                ->when($mechanicIds !== null, fn ($query) => $query->whereIn('mechanic_id', $mechanicIds))
                ->when($dated, fn ($query) => $query
                    ->when($data['days'] ?? null, fn ($query, int $days) => $query->where('date', '>=', now()->subDays($days)))
                    ->when($data['from'] ?? null, fn ($query, string $from) => $query->where('date', '>=', $from.' 00:00:00'))
                    ->when($data['to'] ?? null, fn ($query, string $to) => $query->where('date', '<=', $to.' 23:59:59'))))
            ->when($orderId !== null, fn ($query) => $query->where('id', $orderId))
            ->when($workshopIds !== null, fn ($query) => $query->whereIn('workshop_id', $workshopIds))
            ->when($status, fn ($query, string $status) => $query->where('status', $status),
                fn ($query) => $query->when($ranking, fn ($query) => $query->where('status', '!=', ServiceOrderStatusEnum::Voided))->unless($anyStatus, fn ($query) => $query->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided])));

        $orders = $matching(true)->with(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'workshop', 'labors'])
            ->when($ranking, fn ($query) => $query->orderByDesc($orderBy), fn ($query) => $query->latest('id'))->limit($data['limit'] ?? 30)->get()
            ->map(fn (ServiceOrder $order): array => $this->orderSummary($order, $user))->all();

        $hasDateFilter = filled($data['days'] ?? null) || filled($data['from'] ?? null) || filled($data['to'] ?? null);
        $outsideDates = $hasDateFilter ? $matching(false)->count() - $matching(true)->count() : 0;
        $dateNote = $outsideDates > 0 ? "{$outsideDates} more matching order(s) were left out by the date filter (days/from/to). Tell the user and offer to repeat the search without dates." : null;

        if ($orders === []) {
            return Response::json([
                'count' => 0,
                'orders' => [],
                'filters_applied' => array_filter($data),
                'date_filter_note' => $dateNote,
                'message' => 'No service orders matched these filters. Without a vehicle or order number only active orders are listed: retry with status CLOSED or VOIDED to see finished ones, or with a single shorter keyword for the vehicle, mechanic or workshop.',
            ]);
        }

        return Response::json(array_filter(['count' => count($orders), 'orders' => $orders, 'date_filter_note' => $dateNote]));
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->description('Order number as shown in the app (for example 2026112301) or just its id. Returns that order in any status.'),
            'status' => $schema->string()->enum(array_column(ServiceOrderStatusEnum::cases(), 'value'))->description('Order status. Omit it to list only active orders (OPEN, IN_PROGRESS, PAUSED, PENDING_APPROVAL), or all statuses when filtering by vehicle or number.'),
            'type' => $schema->string()->enum(array_column(ServiceRequestTypeEnum::cases(), 'value'))->description('Kind of service: PREVENTIVE, CORRECTIVE, ATTACH or DETACH.'),
            'vehicle' => $schema->string()->description('Vehicle plate, unit code or description (for example "AL8360"). Part of it is enough. Returns orders in any status.'),
            'mechanic' => $schema->string()->description('Mechanic name. Part of it is enough.'),
            'workshop' => $schema->string()->description('Workshop name. Part of it is enough.'),
            'from' => $schema->string()->description('Only orders requested on or after this date, format YYYY-MM-DD.'),
            'to' => $schema->string()->description('Only orders requested on or before this date, format YYYY-MM-DD.'),
            'days' => $schema->integer()->description('Only orders requested in the last N days. Use ONLY when the user explicitly asks for a time window; otherwise omit it, because it hides older orders.'),
            'limit' => $schema->integer()->description('Maximum number of orders, newest first (default 30, max 100).'),
            'order_by' => $schema->string()->enum(['newest', 'total_cost', 'net_minutes'])->description('Sort order. Default newest. Use total_cost for "most expensive" or "highest cost" questions (needs permission to see costs) and net_minutes for "longest job" questions. When ranking, orders in ALL statuses are considered (voided ones excluded) unless you also pass status, so do not pass status for superlative questions.'),
        ];
    }
}
