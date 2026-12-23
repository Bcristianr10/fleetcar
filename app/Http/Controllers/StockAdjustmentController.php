<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Workshop;
use Illuminate\Support\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Corrección de existencias (solo administrador). Queda en la bitácora con su motivo. */
class StockAdjustmentController extends Controller
{
    public function edit(Request $request): View
    {
        $layers = $this->layers($request);

        return view('inventory.adjust', [
            'layers' => $layers,
            'item' => Item::findOrFail($request->integer('item_id')),
            'workshop' => Workshop::findOrFail($request->integer('workshop_id')),
            'company' => Company::findOrFail($request->integer('company_id')),
            'total' => $layers->sum('available_quantity'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'decimal:0,3', 'min:0', 'max:999999999'],
            'reason' => ['required', 'string', 'max:500'],
        ], attributes: ['quantity' => __('Quantity'), 'reason' => __('Reason')]);

        DB::transaction(function () use ($request, $data): void {
            $layers = $this->layers($request, true);
            $before = $layers->reduce(fn (string $total, Stock $layer): string => bcadd($total, $layer->available_quantity, 3), '0.000');
            $difference = bcsub($data['quantity'], $before, 3);
            $pending = bccomp($difference, '0', 3) < 0 ? bcmul($difference, '-1', 3) : '0';

            // Si sobra, lo que falta sale primero de lo más antiguo; si falta, se suma a la entrada más reciente.
            foreach ($layers->where('available_quantity', '>', 0) as $layer) {
                if (bccomp($pending, '0', 3) <= 0) {
                    break;
                }

                $taken = bccomp($layer->available_quantity, $pending, 3) >= 0 ? $pending : $layer->available_quantity;
                $layer->update(['available_quantity' => bcsub($layer->available_quantity, $taken, 3)]);
                $pending = bcsub($pending, $taken, 3);
            }

            $last = $layers->last();

            if (bccomp($pending, '0', 3) > 0) {
                $last->update(['available_quantity' => bcsub($last->available_quantity, $pending, 3)]);
            } elseif (bccomp($difference, '0', 3) > 0) {
                $last->update(['available_quantity' => bcadd($last->available_quantity, $difference, 3)]);
            }

            $key = $last->only(['workshop_id', 'company_id']);
            ActivityLog::record($last, ActivityActionEnum::Update, [...$key, 'available_quantity' => $before], [...$key, 'available_quantity' => $data['quantity'], 'reason' => $data['reason']]);
        });

        return to_route('inventory.index')->with('success', __('Saved successfully.'));
    }

    /** Entradas del repuesto en el taller y empresa indicados, de la más antigua a la más reciente. */
    private function layers(Request $request, bool $lock = false): Collection
    {
        $layers = Stock::query()->forItem($request->integer('item_id'))
            ->where(['workshop_id' => $request->integer('workshop_id'), 'company_id' => $request->integer('company_id')])
            ->when($lock, fn ($query) => $query->lockForUpdate())->get();

        abort_if($layers->isEmpty(), 404);

        return $layers;
    }
}
