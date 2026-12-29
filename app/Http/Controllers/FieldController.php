<?php

namespace App\Http\Controllers;

use App\Actions\SyncOfflineOperation;
use App\Actions\VoidActions;
use App\Enums\ApprovalStatusEnum;
use App\Enums\LocationActionEnum;
use App\Enums\VoidStatusEnum;
use App\Enums\OdometerReadingStatusEnum;
use App\Enums\OfflineOperationStatusEnum;
use App\Enums\OfflineOperationTypeEnum;
use App\Enums\OwnershipEnum;
use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Enums\ServiceSiteEnum;
use App\Models\ChecklistTemplate;
use App\Models\Item;
use App\Models\JobType;
use App\Models\PurchaseOrder;
use App\Models\ServicePackage;
use App\Models\Supplier;
use App\Models\OdometerReading;
use App\Models\OfflineOperation;
use App\Models\ServiceOrder;
use App\Models\Stock;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Módulo del mecánico: el único que funciona sin conexión. */
class FieldController extends Controller
{
    public function index(): View
    {
        return view('field.index');
    }

    /** Datos que el teléfono guarda para trabajar sin señal. */
    public function data(Request $request): JsonResponse
    {
        $workshops = $request->user()->workshops()->where('active', true)->with('companies:id,name')->get();
        $companyIds = $workshops->flatMap->companies->pluck('id')->unique();
        $canBuy = $request->user()->can(PermissionsEnum::RequestEmergencyPurchases->value);

        return response()->json([
            'token' => csrf_token(),
            'downloaded_at' => now()->toIso8601String(),
            'me' => ['id' => $request->user()->id, 'name' => $request->user()->name],
            'workshops' => $workshops->map(fn ($workshop): array => [
                ...$workshop->only(['id', 'name', 'latitude', 'longitude', 'radius_meters', 'tolerance_meters', 'requires_location']),
                'company_ids' => $workshop->companies->pluck('id'),
                'company_names' => $workshop->companies->pluck('name', 'id'),
            ]),
            // Solo lectura: lo que el resto del taller tiene abierto y quién lo inició.
            'workshop_orders' => ServiceOrder::with(['serviceRequest.vehicle', 'serviceRequest.mechanic:id,name', 'assignedMechanics:id,name', 'takeoverRequests' => fn ($query) => $query->where('user_id', $request->user()->id)->latest('id')])
                ->whereIn('workshop_id', $workshops->pluck('id'))
                ->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided])
                ->whereDoesntHave('serviceRequest', fn ($query) => $query->where('mechanic_id', $request->user()->id))
                ->whereDoesntHave('assignedMechanics', fn ($query) => $query->whereKey($request->user()->id))
                ->latest('id')->limit(100)->get()->map(fn (ServiceOrder $order): array => [
                    'id' => $order->id,
                    'plate' => $order->serviceRequest->vehicle->plate,
                    'status' => $order->finished_at && $order->status !== ServiceOrderStatusEnum::PendingApproval ? 'FINISHED' : $order->status->value,
                    'started_by' => $order->serviceRequest->mechanic->name,
                    'team' => $order->assignedMechanics->pluck('name')->reject(fn (string $name): bool => $name === $order->serviceRequest->mechanic->name)->values(),
                    'started_at' => ($order->started_at ?? $order->created_at)?->toIso8601String(),
                    'workshop_id' => $order->workshop_id,
                    'takeover' => $order->takeoverRequests->first()?->status->value,
                ]),
            'orders' => ServiceOrder::with(['serviceRequest.vehicle', 'pauses', 'serviceOrderChecklists', 'signatures', 'voids', 'externalExpenses', 'evidences', 'emergencyPurchases.supplier', 'emergencyPurchases.purchaseOrderLines.item', 'locationEvents', 'labors.jobType.jobCategory', 'labors.sessions.user', 'labors.completedBy', 'customerParts', 'labors.jobType.items', 'assignedMechanics:id'])
                ->whereNotNull('uuid')
                ->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided])
                ->where(fn ($query) => $query->whereHas('serviceRequest', fn ($query) => $query->where('mechanic_id', $request->user()->id))
                    ->orWhereHas('assignedMechanics', fn ($query) => $query->whereKey($request->user()->id)))
                ->get()->map(fn (ServiceOrder $order): array => [
                    'uuid' => $order->uuid,
                    'vehicle_id' => $order->serviceRequest->vehicle_id,
                    'plate' => $order->serviceRequest->vehicle->plate,
                    'status' => $order->status === ServiceOrderStatusEnum::PendingApproval ? $order->status->value : ($order->finished_at ? 'FINISHED' : $order->status->value),
                    'workshop_id' => $order->workshop_id,
                    'company_id' => $order->company_id,
                    'site' => $order->site->value,
                    'arrived' => $order->locationEvents->contains('action', LocationActionEnum::Arrive),
                    'evidence_types' => $order->evidences->map(fn ($evidence): string => $evidence->type->value),
                    'finished_at' => $order->finished_at?->toIso8601String(),
                    'estimated_minutes' => $order->estimated_minutes,
                    'primary_mechanic_id' => $order->serviceRequest->mechanic_id,
                    'mechanic_ids' => $order->assignedMechanics->pluck('id')->push($order->serviceRequest->mechanic_id)->unique()->values(),
                    'checklists' => $order->serviceOrderChecklists->pluck('stage'),
                    'signatures' => $order->signatures->pluck('stage'),
                    'tasks' => $order->labors->map(fn ($labor): array => [
                        'id' => $labor->id,
                        'name' => $labor->jobType->name,
                        'category' => $labor->jobType->jobCategory?->name,
                        'note' => $labor->note,
                        'status' => $labor->status->value,
                        'done_by' => $labor->completedBy?->name,
                        'mine' => $labor->sessions->contains(fn ($session): bool => $session->ended_at === null && $session->user_id === $request->user()->id),
                        'others' => $labor->sessions->filter(fn ($session): bool => $session->ended_at === null && $session->user_id !== $request->user()->id)->map(fn ($session): string => $session->user->name)->values(),
                    ]),
                    'signature_required' => $order->serviceRequest->vehicle->ownership === OwnershipEnum::External,
                    // Solo cuentan las fotos del final del trabajo; en un rescate se ven todas.
                    'evidences' => $order->evidences->filter(fn ($evidence): bool => $order->site === ServiceSiteEnum::Road || ($order->finished_at && $evidence->device_date >= $order->finished_at))->values()->map(fn ($evidence): array => [
                        'id' => $evidence->id,
                        'type' => $evidence->type->value,
                        'url' => route('service-orders.evidence', $evidence, absolute: false),
                        'date' => $evidence->device_date->toIso8601String(),
                    ]),
                    'photos' => $order->evidences->filter(fn ($evidence): bool => $order->finished_at && $evidence->device_date >= $order->finished_at)->count(),
                    'void_requested' => $order->voids->contains('status', VoidStatusEnum::Requested),
                    'lines' => app(VoidActions::class)->outstanding($order)->map(fn ($line): array => [
                        'id' => $line->id,
                        'item' => $line->batch->purchaseOrderLine->item->name,
                        'unit' => $line->batch->purchaseOrderLine->item->unit,
                        'batch_id' => $line->batch_id,
                        'quantity' => $line->outstanding,
                    ]),
                    'purchases' => $order->emergencyPurchases->map(fn (PurchaseOrder $purchase): array => [
                        'id' => $purchase->id,
                        'status' => $purchase->status->value,
                        'label' => $purchase->status->label(),
                        'receivable' => $purchase->isReceivable(),
                        'supplier' => $purchase->supplier->name,
                        'item' => $purchase->purchaseOrderLines->first()?->item->name,
                        'quantity' => $purchase->purchaseOrderLines->first()?->ordered_quantity,
                        'estimated_cost' => $purchase->purchaseOrderLines->first()?->estimated_cost,
                    ]),
                    'suggested_parts' => $order->labors->flatMap(fn ($labor) => $labor->jobType?->items ?? [])->pluck('name')->unique()->values(),
                    'customer_parts' => $order->customerParts->map(fn ($part): array => ['id' => $part->id, 'description' => $part->description, 'quantity' => $part->quantity, 'unit' => $part->unit]),
                    'expenses' => $order->externalExpenses->map(fn ($expense): array => [
                        'id' => $expense->id,
                        'description' => $expense->description,
                        'amount' => $expense->amount,
                        'status' => $expense->status->value,
                    ]),
                    'started_at' => $order->started_at?->toIso8601String(),
                    'pauses' => $order->pauses->map(fn ($pause): array => [
                        'started_at' => $pause->started_at->toIso8601String(),
                        'finished_at' => $pause->finished_at?->toIso8601String(),
                    ]),
                ]),
            'vehicles' => Vehicle::whereIn('company_id', $companyIds)->orderBy('plate')
                ->select(['id', 'company_id', 'plate', 'unit_code', 'mounted_on_id', 'category', 'meter_type', 'current_km', 'current_hours', 'warranty_until_date', 'warranty_until_km'])
                ->withMax(['odometerReadings as last_reading_at' => fn ($query) => $query], 'date')
                ->with(['warrantyApprovals' => fn ($query) => $query->whereNull('service_request_id')->where('status', '!=', ApprovalStatusEnum::Rejected)])
                ->get()->map(fn (Vehicle $vehicle): array => [
                    ...$vehicle->withoutRelations()->toArray(),
                    'warranty_work' => $vehicle->warrantyApprovals->first()?->status->value,
                    'last_reading_at' => $vehicle->last_reading_at ? Carbon::parse($vehicle->last_reading_at)->toIso8601String() : null,
                ]),
            'mechanics' => User::role(RolesEnum::Mechanic->value)->where('active', true)->with('workshops:id')->orderBy('name')->get()->map(fn (User $mechanic): array => [
                'id' => $mechanic->id,
                'name' => $mechanic->name,
                'workshop_ids' => $mechanic->workshops->pluck('id')->intersect($workshops->pluck('id'))->values(),
            ])->filter(fn (array $mechanic): bool => $mechanic['workshop_ids']->isNotEmpty())->values(),
            'job_types' => JobType::with(['jobCategory:id,name', 'items:id,name'])->orderBy('name')->get(),
            'packages' => ServicePackage::where('active', true)->with('jobTypes:id')->orderBy('name')->get()->map(fn (ServicePackage $package): array => [
                'id' => $package->id,
                'name' => $package->name,
                'job_type_ids' => $package->jobTypes->pluck('id'),
            ]),
            // Solo para quien puede pedir compras de emergencia.
            'suppliers' => $canBuy ? Supplier::where('active', true)->orderBy('name')->get(['id', 'name', 'payment_terms']) : [],
            'items' => $canBuy ? Item::orderBy('name')->get(['id', 'name', 'unit']) : [],
            'settings' => SystemSetting::pluck('value', 'key'),
            // Solo los que la oficina aún no ha resuelto.
            'conflicts' => OfflineOperation::where(['user_id' => $request->user()->id, 'status' => OfflineOperationStatusEnum::Conflict])
                ->whereNull('payload->reading_id')->oldest('device_date')->get()->map(fn (OfflineOperation $operation): array => [
                    'type' => $operation->type,
                    'order_uuid' => $operation->payload['order_uuid'] ?? ($operation->type === OfflineOperationTypeEnum::CreateService->value ? $operation->uuid : null),
                    'vehicle_id' => $operation->payload['vehicle_id'] ?? null,
                    'details' => $operation->details,
                    'device_date' => $operation->device_date->toIso8601String(),
                ])->toBase(),
            'checklists' => ChecklistTemplate::where('active', true)->with('templateItems')->get()
                ->each(fn (ChecklistTemplate $template) => $template->templateItems->each(fn ($item) => $item->description = __($item->description))),
            // El mecánico ve existencias por repuesto; de qué capa sale lo decide el servidor (FIFO).
            'stock' => Stock::whereIn('workshop_id', $workshops->pluck('id'))->with('batch.purchaseOrderLine.item')->get()
                ->groupBy(fn (Stock $stock): string => "{$stock->batch->purchaseOrderLine->item_id}|{$stock->workshop_id}|{$stock->company_id}")
                ->map(fn ($group): array => [
                    'item_id' => $group->first()->batch->purchaseOrderLine->item_id,
                    'workshop_id' => $group->first()->workshop_id,
                    'company_id' => $group->first()->company_id,
                    'item' => $group->first()->batch->purchaseOrderLine->item->name,
                    'unit' => $group->first()->batch->purchaseOrderLine->item->unit,
                    'quantity' => $group->reduce(fn (string $total, Stock $stock): string => bcadd($total, $stock->available_quantity, 3), '0.000'),
                ])->filter(fn (array $row): bool => bccomp($row['quantity'], '0', 3) > 0)->sortBy('item')->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function sync(Request $request, SyncOfflineOperation $syncOfflineOperation): JsonResponse
    {
        $operations = $request->validate([
            'operations' => ['required', 'array', 'max:100'],
            'operations.*.uuid' => ['required', 'uuid'],
            'operations.*.type' => ['required', Rule::enum(OfflineOperationTypeEnum::class)],
            'operations.*.payload' => ['required', 'array'],
            'operations.*.device_date' => ['required', 'date', 'before:+10 minutes'],
        ])['operations'];

        // En el orden en que se capturaron; una operación ajena no detiene las demás.
        return response()->json(['results' => array_map(function (array $data) use ($syncOfflineOperation, $request): array {
            try {
                return $syncOfflineOperation->handle($data, $request->user())->only(['uuid', 'status', 'details']);
            } catch (HttpException) {
                return ['uuid' => $data['uuid'], 'status' => OfflineOperationStatusEnum::Rejected->value, 'details' => __('This operation does not belong to this user.')];
            }
        }, $operations)]);
    }
}
