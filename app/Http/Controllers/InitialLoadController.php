<?php

namespace App\Http\Controllers;

use App\Actions\ImportHistory;
use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/** Carga inicial del histórico desde Excel; solo para el administrador. */
class InitialLoadController extends Controller
{
    public function index(): View
    {
        return view('initial-load.index');
    }

    public function store(Request $request, ImportHistory $importHistory): RedirectResponse
    {
        $rules = ['required', 'file', 'extensions:xlsx', 'max:5120'];
        $request->validate(['repairs' => $rules, 'program' => $rules], attributes: ['repairs' => __('Repair report'), 'program' => __('Maintenance program')]);

        // Son cientos de órdenes: se amplía el límite solo para esta petición.
        set_time_limit(300);

        $summary = $importHistory->handle($request->file('program')->getRealPath(), $request->file('repairs')->getRealPath(), $request->user());

        ActivityLog::record($request->user(), ActivityActionEnum::Other, null, ['initial_load' => collect($summary)->except('rejected')->all()]);

        return to_route('initial-load.index')
            ->with('success', __('Loaded: :vehicles equipment, :orders historical orders and :parts part lines.', Arr::except($summary, 'rejected')))
            ->with('rejected', $summary['rejected']);
    }
}
