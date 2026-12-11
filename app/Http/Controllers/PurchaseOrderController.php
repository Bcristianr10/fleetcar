<?php

namespace App\Http\Controllers;

use App\Actions\PurchaseOrderActions;
use App\Enums\PartDestinationEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Http\Requests\PurchaseOrderRequest;
use App\Models\Batch;
use App\Models\Company;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private PurchaseOrderActions $actions) {}

    public function index(Request $request): View
    {
        return $this->list(PurchaseOrderStatusEnum::tryFrom($request->string('status')->value()), 'purchases.index', __('Purchase orders'));
    }

    public function approvals(): View
    {
        return $this->list(PurchaseOrderStatusEnum::PendingApproval, 'approvals.index', __('Approvals'));
    }

    public function create(Request $request): View
    {
        $order = new PurchaseOrder;

        // Duplicar: copia proveedor, destino y líneas de una orden anterior.
        if ($source = PurchaseOrder::with('purchaseOrderLines')->find($request->integer('from'))) {
            $order->fill($source->only(['supplier_id', 'company_id', 'workshop_id', 'receipt_flow', 'payment_terms']))->setRelation('purchaseOrderLines', $source->purchaseOrderLines);
        }

        return $this->form($order);
    }

    public function edit(PurchaseOrder $purchase): View
    {
        abort_unless($purchase->isEditable(), 403);

        return $this->form($purchase);
    }

    public function store(PurchaseOrderRequest $request): RedirectResponse
    {
        $order = $this->actions->save($request->validated(), $request->user());

        return to_route('purchases.show', $order)->with('success', __('Purchase order sent for approval.'));
    }

    public function update(PurchaseOrderRequest $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->actions->save($request->validated(), $request->user(), $purchase);

        return to_route('purchases.show', $purchase)->with('success', __('Purchase order sent for approval.'));
    }

    public function show(PurchaseOrder $purchase): View
    {
        $purchase->load(['supplier', 'company', 'workshop', 'createdBy', 'approvedBy', 'serviceOrder.serviceRequest.vehicle', 'purchaseOrderLines.vehicle', 'purchaseOrderLines.item', 'purchaseOrderLines.batches', 'goodsReceipts.receivedBy']);

        return view('purchases.show', ['order' => $purchase]);
    }

    public function approve(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->actions->approve($purchase, $request->user());

        return to_route('purchases.show', $purchase)->with('success', __('Purchase order approved.'));
    }

    public function reject(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->actions->reject($purchase, $request->validate(['reason' => ['required', 'string', 'max:500']])['reason']);

        return to_route('purchases.show', $purchase)->with('success', __('Purchase order rejected.'));
    }

    public function cancel(PurchaseOrder $purchase): RedirectResponse
    {
        $this->actions->cancel($purchase);

        return to_route('purchases.show', $purchase)->with('success', __('Purchase order cancelled.'));
    }

    public function close(Request $request, PurchaseOrder $purchase): RedirectResponse
    {
        $this->actions->close($purchase, $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => __('Reason')])['reason']);

        return to_route('purchases.show', $purchase)->with('success', __('Pending balance closed.'));
    }

    private function list(?PurchaseOrderStatusEnum $status, string $routeName, string $title): View
    {
        return view('purchases.index', [
            'orders' => PurchaseOrder::query()->with(['supplier', 'company', 'workshop', 'purchaseOrderLines'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->where(fn ($query) => $query->where('date', '>=', $this->since())
                    ->orWhereNotIn('status', [PurchaseOrderStatusEnum::Closed, PurchaseOrderStatusEnum::Cancelled]))
                ->latest('id')->get(),
            'status' => $status,
            'since' => $this->since(),
            'routeName' => $routeName,
            'title' => $title,
        ]);
    }

    private function form(PurchaseOrder $order): View
    {
        return view('purchases.form', [
            'order' => $order,
            'supplierItems' => Supplier::with('items:id')->where('active', true)->get()->mapWithKeys(fn (Supplier $supplier): array => [$supplier->id => $supplier->items->modelKeys()]),
            // Costo real de la última recepción de cada artículo.
            'lastCosts' => Batch::with('purchaseOrderLine:id,item_id')->latest('id')->get()->unique('purchaseOrderLine.item_id')
                ->mapWithKeys(fn (Batch $batch): array => [$batch->purchaseOrderLine->item_id => $batch->actual_unit_cost]),
            'suppliers' => Supplier::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'companies' => Company::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'workshops' => Workshop::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'items' => Item::orderBy('name')->get()->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->name} ({$item->unit})"]),
            'destinations' => [PartDestinationEnum::Stock->value => PartDestinationEnum::Stock->label()]
                + Vehicle::with('company')->orderBy('plate')->get()->mapWithKeys(fn (Vehicle $vehicle): array => [$vehicle->id => "{$vehicle->plate} · {$vehicle->company->name}"])->all(),
            'lines' => old('lines', $order->purchaseOrderLines->map(fn (PurchaseOrderLine $line): array => [
                ...$line->only(['item_id', 'ordered_quantity', 'estimated_cost']),
                'destination_ref' => $line->destination === PartDestinationEnum::Stock ? PartDestinationEnum::Stock->value : $line->vehicle_id,
            ])->all() ?: [[]]),
        ]);
    }
}
