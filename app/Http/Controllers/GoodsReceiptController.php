<?php

namespace App\Http\Controllers;

use App\Actions\RegisterGoodsReceipt;
use App\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function index(Request $request): View
    {
        return view('receipts.index', [
            'orders' => PurchaseOrder::query()->receivableBy($request->user())->with(['supplier', 'company', 'workshop'])->oldest('id')->get(),
        ]);
    }

    public function create(Request $request, PurchaseOrder $purchase): View
    {
        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($purchase->id)->exists(), 403);

        return view('receipts.form', ['order' => $purchase->load(['supplier', 'workshop', 'purchaseOrderLines.item', 'purchaseOrderLines.batches'])]);
    }

    public function store(Request $request, PurchaseOrder $purchase, RegisterGoodsReceipt $registerGoodsReceipt): RedirectResponse
    {
        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($purchase->id)->exists(), 403);

        $lines = $request->validate([
            'lines' => ['required', 'array'],
            'lines.*.quantity' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'lines.*.actual_unit_cost' => ['nullable', 'required_unless:lines.*.quantity,null,0', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'lines.*.manufactured_on' => ['nullable', 'date', 'before_or_equal:today'],
            'lines.*.expires_on' => ['nullable', 'date', 'after:lines.*.manufactured_on'],
        ])['lines'];

        $received = collect($lines)->filter(fn (array $line): bool => (float) ($line['quantity'] ?? 0) > 0);

        throw_if($received->isEmpty(), ValidationException::withMessages(['lines' => __('Enter at least one received quantity.')]));
        throw_if($received->contains(fn (array $line): bool => blank($line['actual_unit_cost'] ?? null)), ValidationException::withMessages([
            'lines' => __('Enter the actual cost of every received line.'),
        ]));

        $registerGoodsReceipt->handle($purchase, $lines, $request->user());

        return to_route('purchases.show', $purchase)->with('success', __('Receipt registered.'));
    }
}
