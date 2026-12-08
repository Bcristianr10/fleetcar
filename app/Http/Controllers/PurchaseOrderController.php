<?php

namespace App\Http\Controllers;

use App\Actions\PurchaseOrderActions;
use App\Enums\PurchaseOrderStatusEnum;
use App\Http\Requests\PurchaseOrderRequest;
use App\Models\Company;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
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

    public function create(): View
    {
        return $this->form(new PurchaseOrder);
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
        $purchase->load(['supplier', 'company', 'workshop', 'createdBy', 'approvedBy', 'purchaseOrderLines.item', 'purchaseOrderLines.batches', 'goodsReceipts.receivedBy']);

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
            'orders' => PurchaseOrder::query()->with(['supplier', 'company', 'workshop'])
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
            'suppliers' => Supplier::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'companies' => Company::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'workshops' => Workshop::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'items' => Item::orderBy('name')->get()->mapWithKeys(fn (Item $item): array => [$item->id => "{$item->name} ({$item->unit})"]),
            'lines' => old('lines', $order->purchaseOrderLines->map->only(['item_id', 'ordered_quantity', 'estimated_cost'])->all() ?: [[]]),
        ]);
    }
}
