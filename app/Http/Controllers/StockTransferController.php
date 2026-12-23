<?php

namespace App\Http\Controllers;

use App\Actions\CreateStockTransfer;
use App\Models\CompanyWorkshop;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\Workshop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockTransferController extends Controller
{
    public function index(): View
    {
        return view('transfers.index', [
            'transfers' => StockTransfer::query()
                ->with(['sourceWorkshop', 'destinationWorkshop', 'user', 'stockTransferLines.batch.purchaseOrderLine.item'])
                ->where('date', '>=', $this->since())->latest('id')->get(),
            'since' => $this->since(),
        ]);
    }

    public function create(Request $request): View
    {
        $sourceId = (int) old('source_workshop_id', $request->integer('source_workshop_id'));

        return view('transfers.form', [
            'sourceId' => $sourceId,
            'workshops' => Workshop::where('active', true)->orderBy('name')->pluck('name', 'id'),
            'stocks' => Stock::query()->with(['batch.purchaseOrderLine.item', 'company'])
                ->where('workshop_id', $sourceId)->where('available_quantity', '>', 0)->get()
                ->groupBy(fn (Stock $stock): string => $stock->batch->purchaseOrderLine->item_id.':'.$stock->company_id)
                ->map(fn ($group): array => [
                    'key' => $group->first()->batch->purchaseOrderLine->item_id.':'.$group->first()->company_id,
                    'item' => $group->first()->batch->purchaseOrderLine->item,
                    'company' => $group->first()->company,
                    'quantity' => $group->sum('available_quantity'),
                ])->sortBy(fn (array $row): string => $row['item']->name)->values(),
        ]);
    }

    public function store(Request $request, CreateStockTransfer $createStockTransfer): RedirectResponse
    {
        $data = $request->validate([
            'source_workshop_id' => ['required', 'exists:workshops,id'],
            'destination_workshop_id' => ['required', 'different:source_workshop_id', Rule::exists('workshops', 'id')->where('active', true)],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.stock' => ['required', 'distinct', 'regex:/^\d+:\d+$/'],
            'lines.*.quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
        ]);

        $lines = collect($data['lines'])->map(function (array $line): array {
            [$itemId, $companyId] = explode(':', $line['stock']);

            return ['item_id' => (int) $itemId, 'company_id' => (int) $companyId, 'quantity' => $line['quantity']];
        })->values();

        $served = CompanyWorkshop::where('workshop_id', $data['destination_workshop_id'])->pluck('company_id');

        throw_if($lines->pluck('company_id')->diff($served)->isNotEmpty(), ValidationException::withMessages([
            'destination_workshop_id' => __('The destination workshop does not serve the company that owns the stock.'),
        ]));

        $createStockTransfer->handle((int) $data['source_workshop_id'], (int) $data['destination_workshop_id'], $lines->all(), $request->user());

        return to_route('transfers.index')->with('success', __('Transfer registered.'));
    }
}
