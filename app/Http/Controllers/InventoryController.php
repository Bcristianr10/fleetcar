<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Stock;
use App\Models\Workshop;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('inventory.index', [
            'stocks' => Stock::query()->with(['batch.purchaseOrderLine.item', 'workshop', 'company'])
                ->where('available_quantity', '!=', 0)
                ->when($request->integer('workshop_id'), fn ($query, int $id) => $query->where('workshop_id', $id))
                ->when($request->integer('company_id'), fn ($query, int $id) => $query->where('company_id', $id))
                ->orderBy('batch_id')->get(),
            'workshops' => Workshop::orderBy('name')->pluck('name', 'id'),
            'companies' => Company::orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
