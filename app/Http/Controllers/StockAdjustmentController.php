<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use App\Models\Stock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Corrección de existencias (solo administrador). Queda en la bitácora con su motivo. */
class StockAdjustmentController extends Controller
{
    public function edit(Request $request): View
    {
        return view('inventory.adjust', ['stock' => $this->find($request)->load(['batch.purchaseOrderLine.item', 'workshop', 'company'])]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'decimal:0,3', 'min:0', 'max:999999999'],
            'reason' => ['required', 'string', 'max:500'],
        ], attributes: ['quantity' => __('Quantity'), 'reason' => __('Reason')]);

        DB::transaction(function () use ($request, $data): void {
            $stock = $this->find($request, true);
            $key = $stock->only(['workshop_id', 'company_id']);
            $old = [...$key, 'available_quantity' => $stock->available_quantity];
            $stock->update(['available_quantity' => $data['quantity']]);

            ActivityLog::record($stock, ActivityActionEnum::Update, $old, [...$key, 'available_quantity' => $stock->available_quantity, 'reason' => $data['reason']]);
        });

        return to_route('inventory.index')->with('success', __('Saved successfully.'));
    }

    private function find(Request $request, bool $lock = false): Stock
    {
        return Stock::query()->where([
            'batch_id' => $request->integer('batch_id'),
            'workshop_id' => $request->integer('workshop_id'),
            'company_id' => $request->integer('company_id'),
        ])->when($lock, fn ($query) => $query->lockForUpdate())->firstOrFail();
    }
}
