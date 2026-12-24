<?php

namespace App\Http\Controllers;

use App\Actions\ServiceActions;
use App\Actions\TakeoverActions;
use App\Models\ServiceOrderTakeoverRequest;
use App\Actions\VoidActions;
use App\Models\ServiceOrderLabor;
use App\Enums\ActivityActionEnum;
use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\ServiceOrderExternalExpense;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderEvidence;
use App\Models\ServiceOrderSignature;
use App\Models\ServiceRequest;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ServiceOrderController extends Controller
{
    public function index(Request $request): View
    {
        $serviceRequests = ServiceRequest::with(['vehicle', 'mechanic', 'serviceOrder.workshop', 'serviceOrder.labors', 'serviceOrder.externalExpenses', 'externalService'])
            ->visibleTo($request->user())
            ->when($request->query('category'), fn ($query, string $category) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category)))
            ->where(fn ($query) => $query->where('date', '>=', $this->since())
                ->orWhereHas('serviceOrder', fn ($query) => $query->whereNotIn('status', [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided])))
            ->latest('id')->get();

        return view('service-orders.index', [
            'serviceRequests' => $serviceRequests,
            'since' => $this->since(),
            // Comparación entre lo que cuesta hacerlo en casa y lo pagado a terceros.
            'costs' => $request->user()->seesAllServiceOrders() ? [
                __('Internal real cost') => $serviceRequests->sum(fn (ServiceRequest $item): float => $item->serviceOrder?->status === ServiceOrderStatusEnum::Voided ? 0 : (float) $item->serviceOrder?->real_cost),
                __('Outsourced services') => $serviceRequests->sum(fn (ServiceRequest $item): float => (float) $item->externalService?->cost
                    + (float) $item->serviceOrder?->externalExpenses->where('status', ExpenseStatusEnum::Approved)->sum('amount')),
            ] : [],
        ]);
    }

    public function show(Request $request, ServiceOrder $order, VoidActions $voids): View
    {
        $this->authorizeOrder($request, $order);

        $order->load(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'serviceRequest.warrantyApproval.resolvedBy', 'assignedMechanics', 'workshop', 'serviceOrderChecklists.answers.item', 'evidences', 'signatures', 'locationEvents',
            'takeoverRequests.user', 'labors.jobType.jobCategory', 'labors.sessions.user', 'labors.completedBy', 'labors.addedBy', 'pauses', 'materialIssues.materialIssueLines.batch.purchaseOrderLine.item', 'materialReturns.user', 'materialReturns.materialReturnLines.materialIssueLine.batch.purchaseOrderLine.item',
            'externalExpenses.registeredBy', 'externalExpenses.resolvedBy', 'customerParts.registeredBy', 'reviews.user', 'approvedBy', 'historicalPartUsages.item', 'voids.requestedBy', 'voids.authorizedBy']);

        $isOpen = ! in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true);

        return view('service-orders.show', [
            'order' => $order,
            'mechanics' => $isOpen && $request->user()->can(PermissionsEnum::ManageServiceOrders->value) ? $this->mechanics($order) : null,
            'outstanding' => $isOpen && $request->user()->can(PermissionsEnum::ManageServiceOrders->value) ? $voids->outstanding($order)->keyBy('id') : collect(),
        ]);
    }

    /** Informe para el cliente en PDF, sin costos internos; se abre directamente en el navegador. */
    public function report(Request $request, ServiceOrder $order): Response
    {
        $this->authorizeOrder($request, $order);
        $order->load(['company', 'workshop', 'serviceRequest.vehicle', 'serviceRequest.mechanic', 'labors.jobType',
            'materialIssues.materialIssueLines.batch.purchaseOrderLine.item', 'materialIssues.materialIssueLines.materialReturnLines', 'serviceOrderChecklists.answers.item', 'evidences', 'signatures']);

        $local = fn ($date): string => $date?->timezone('America/Bogota')->format('d/m/Y H:i') ?? '—';
        $image = function (string $disk, ?string $path): ?string {
            $storage = Storage::disk($disk);

            return $path && $storage->exists($path) ? 'data:'.$storage->mimeType($path).';base64,'.base64_encode($storage->get($path)) : null;
        };
        $logoFile = collect(File::files(public_path(trim((string) config('branding.wordmarks.light'), '/'))))->first();

        // Las fotos viajan incrustadas y pesan: se amplía el límite solo para esta petición.
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        return Pdf::loadView('service-orders.report', [
            'order' => $order,
            'logo' => $logoFile ? 'data:image/svg+xml;base64,'.base64_encode(File::get($logoFile->getPathname())) : null,
            'photos' => $order->evidences->map(fn (ServiceOrderEvidence $evidence): array => ['src' => $image($evidence->disk, $evidence->file_url), 'type' => $evidence->type->label(), 'date' => $local($evidence->device_date), 'location' => $evidence->latitude !== null ? "{$evidence->latitude}, {$evidence->longitude}" : null])->filter(fn (array $photo): bool => $photo['src'] !== null)->values(),
            'signatures' => $order->signatures->map(fn (ServiceOrderSignature $signature): array => ['src' => $image($signature->disk, $signature->signature_url), 'name' => $signature->signer_name, 'date' => $local($signature->date)]),
        ])->setPaper('a4')->stream("orden-{$order->number}-{$order->serviceRequest->vehicle->plate}.pdf");
    }

    /** Si el mecánico no puede seguir, la oficina pasa la orden a otro del mismo taller. */
    public function reassign(Request $request, ServiceOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_if(in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), 409);
        $data = $request->validate(['mechanic_id' => ['required', Rule::in($this->mechanics($order)->keys())]], attributes: ['mechanic_id' => __('Mechanics')]);

        DB::transaction(function () use ($request, $order, $data): void {
            $old = ['mechanic_id' => $order->serviceRequest->mechanic_id];
            $order->serviceRequest->update($data);
            $order->assignedMechanics()->syncWithoutDetaching([$data['mechanic_id'] => ['assigned_by_id' => $request->user()->id, 'assigned_at' => now()]]);

            ActivityLog::record($order, ActivityActionEnum::Update, $old, $data);
        });

        return back()->with('success', __('Saved successfully.'));
    }

    /** Varios mecánicos pueden atender la orden; el principal no se puede retirar. */
    public function assignMechanics(Request $request, ServiceOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_if(in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), 409);
        $data = $request->validate(['mechanic_ids' => ['nullable', 'array'], 'mechanic_ids.*' => ['integer', Rule::in($this->mechanics($order)->keys())]], attributes: ['mechanic_ids' => __('Mechanics')]);

        DB::transaction(function () use ($request, $order, $data): void {
            $old = ['mechanic_ids' => $order->assignedMechanics()->pluck('users.id')->all()];
            $ids = collect($data['mechanic_ids'] ?? [])->push($order->serviceRequest->mechanic_id)->unique();
            $existing = $old['mechanic_ids'];

            $order->assignedMechanics()->sync($ids->mapWithKeys(fn (int $id): array => [$id => in_array($id, $existing, true) ? [] : ['assigned_by_id' => $request->user()->id, 'assigned_at' => now()]])->all());

            ActivityLog::record($order, ActivityActionEnum::Update, $old, ['mechanic_ids' => $ids->values()->all()]);
        });

        return back()->with('success', __('Saved successfully.'));
    }

    /** El supervisor da el visto bueno y la orden queda cerrada. */
    public function resolveTakeover(Request $request, ServiceOrderTakeoverRequest $takeover, TakeoverActions $actions): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject'], 'resolution_note' => ['nullable', 'string', 'max:500']]);
        $actions->resolve($takeover, $request->user(), $data['decision'] === 'approve', $data['resolution_note'] ?? null);

        return back()->with('success', __('Saved successfully.'));
    }

    public function approve(Request $request, ServiceOrder $order, ServiceActions $actions): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']], attributes: ['notes' => __('Notes')]);

        DB::transaction(fn () => $actions->approve($order, $request->user(), now(), $data['notes'] ?? null));

        return back()->with('success', __('Order approved.'));
    }

    public function returnForRework(Request $request, ServiceOrder $order, ServiceActions $actions): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $data = $request->validate(['notes' => ['required', 'string', 'max:500']], attributes: ['notes' => __('Notes')]);

        DB::transaction(fn () => $actions->returnForRework($order, $request->user(), now(), $data['notes']));

        return back()->with('success', __('The order was returned to the mechanic.'));
    }

    /** Solo supervisor o administrador cambian la tarifa o el detalle de un trabajo ya iniciado. */
    public function updateLabor(Request $request, ServiceOrderLabor $labor): RedirectResponse
    {
        $this->authorizeOrder($request, $labor->serviceOrder);
        abort_if(in_array($labor->serviceOrder->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), 409);
        $data = $request->validate(['applied_rate' => ['required', 'numeric', 'min:0', 'max:999999999999'], 'note' => ['nullable', 'string', 'max:500']], attributes: ['applied_rate' => __('Flat rate'), 'note' => __('Notes')]);

        DB::transaction(function () use ($labor, $data): void {
            $order = ServiceOrder::query()->lockForUpdate()->findOrFail($labor->service_order_id);
            $old = $labor->only(['applied_rate', 'note']);
            $rate = number_format((float) $data['applied_rate'], 2, '.', '');

            $order->update(['total_cost' => bcadd($order->total_cost, bcsub($rate, $labor->applied_rate, 2), 2)]);
            $labor->update(['applied_rate' => $rate, 'note' => $data['note'] ?? null]);

            ActivityLog::record($order, ActivityActionEnum::Update, $old, $labor->only(['applied_rate', 'note']));
        });

        return back()->with('success', __('Saved successfully.'));
    }

    public function destroyLabor(Request $request, ServiceOrderLabor $labor): RedirectResponse
    {
        $order = $labor->serviceOrder;
        $this->authorizeOrder($request, $order);
        abort_if(in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), 409);

        if ($labor->sessions()->exists()) {
            return back()->withErrors(['labor' => __('This job already has recorded work time and cannot be removed.')]);
        }

        DB::transaction(function () use ($labor): void {
            $order = ServiceOrder::query()->lockForUpdate()->findOrFail($labor->service_order_id);
            $order->update(['total_cost' => bcsub($order->total_cost, $labor->applied_rate, 2)]);
            ActivityLog::record($order, ActivityActionEnum::Update, $labor->only(['job_type_id', 'applied_rate']), ['removed_labor_id' => $labor->id]);
            $labor->delete();
        });

        return back()->with('success', __('Deleted successfully.'));
    }

    public function rescueAmount(Request $request, ServiceOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        abort_unless($order->billsRescue(), 409);
        $data = $request->validate(['rescue_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999']], attributes: ['rescue_amount' => __('Rescue service amount')]);

        DB::transaction(function () use ($order, $data): void {
            $old = $order->only('rescue_amount');
            $order->update(['rescue_amount' => $data['rescue_amount'] ?? 0]);
            ActivityLog::record($order, ActivityActionEnum::Update, $old, $order->only('rescue_amount'));
        });

        return back()->with('success', __('Saved successfully.'));
    }

    /** Anulación iniciada desde la oficina; la autoriza quien tenga el permiso. */
    public function void(Request $request, ServiceOrder $order, VoidActions $voids): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        DB::transaction(fn () => $voids->request($order, $request->user(), now(), $request->only('reason')));

        return $request->user()->can(PermissionsEnum::ApproveVoids->value)
            ? to_route('voids.index')->with('success', __('Void requested. Authorize it here.'))
            : back()->with('success', __('Void requested.'));
    }

    /** Devuelve al inventario el material que sobró antes de cerrar la orden. */
    public function returnMaterial(Request $request, ServiceOrder $order, VoidActions $voids): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        DB::transaction(fn () => $voids->returnMaterial($order, $request->user(), now(), $request->only(['line_id', 'quantity', 'condition', 'reason'])));

        return back()->with('success', __('Material returned.'));
    }

    public function evidence(Request $request, ServiceOrderEvidence $evidence): StreamedResponse
    {
        $this->authorizeOrder($request, $evidence->serviceOrder);

        return Storage::disk($evidence->disk)->response($evidence->file_url);
    }

    public function signature(Request $request, ServiceOrderSignature $signature): StreamedResponse
    {
        $this->authorizeOrder($request, $signature->serviceOrder);

        return Storage::disk($signature->disk)->response($signature->signature_url);
    }

    public function invoice(Request $request, ServiceOrderExternalExpense $expense): StreamedResponse
    {
        $this->authorizeOrder($request, $expense->serviceOrder);
        abort_unless($expense->file_url !== null, 404);

        return Storage::disk($expense->disk)->response($expense->file_url);
    }

    private function authorizeOrder(Request $request, ServiceOrder $order): void
    {
        abort_unless($order->serviceRequest->isVisibleTo($request->user()), 403);
    }

    /** @return Collection<int, string> */
    private function mechanics(ServiceOrder $order): Collection
    {
        return User::role(RolesEnum::Mechanic->value)->where('active', true)
            ->whereHas('workshops', fn ($query) => $query->whereKey($order->workshop_id))
            ->orderBy('name')->pluck('name', 'id');
    }
}
