<?php

namespace App\Http\Controllers;

use App\Actions\VoidActions;
use App\Enums\ExpenseStatusEnum;
use App\Enums\VoidStatusEnum;
use App\Models\ServiceOrderVoid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoidController extends Controller
{
    public function index(VoidActions $actions): View
    {
        $voids = ServiceOrderVoid::with(['serviceOrder.serviceRequest.vehicle', 'serviceOrder.externalExpenses', 'requestedBy'])
            ->where('status', VoidStatusEnum::Requested)->oldest('requested_at')->get();

        return view('voids.index', [
            'voids' => $voids,
            'impacts' => $voids->mapWithKeys(fn (ServiceOrderVoid $void): array => [$void->id => [
                'materials' => $actions->outstanding($void->serviceOrder)->count(),
                'expenses' => $void->serviceOrder->externalExpenses->where('status', ExpenseStatusEnum::Pending)->count(),
            ]]),
        ]);
    }

    public function show(ServiceOrderVoid $void, VoidActions $voids): View
    {
        abort_unless($void->status === VoidStatusEnum::Requested, 404);

        return view('voids.show', ['void' => $void, 'lines' => $voids->outstanding($void->serviceOrder)]);
    }

    public function authorizeVoid(Request $request, ServiceOrderVoid $void, VoidActions $voids): RedirectResponse
    {
        $data = $request->validate(['conditions' => ['nullable', 'array'], 'conditions.*' => ['string']]);
        $voids->authorize($void, $request->user(), $data['conditions'] ?? []);

        return to_route('voids.index')->with('success', __('Order voided.'));
    }

    public function reject(Request $request, ServiceOrderVoid $void, VoidActions $voids): RedirectResponse
    {
        $voids->reject($void, $request->user(), $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => __('Reason')])['reason']);

        return to_route('voids.index')->with('success', __('Request rejected.'));
    }
}
