<?php

namespace App\Http\Controllers;

use App\Actions\SyncOfflineOperation;
use App\Enums\OfflineOperationStatusEnum;
use App\Models\OfflineOperation;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SyncConflictController extends Controller
{
    public function index(): View
    {
        $operations = OfflineOperation::with('user')->where('status', OfflineOperationStatusEnum::Conflict)->whereNull('payload->reading_id')->oldest('device_date')->get();

        return view('sync-conflicts.index', [
            'operations' => $operations,
            'plates' => Vehicle::whereIn('id', $operations->pluck('payload.vehicle_id'))->pluck('plate', 'id'),
        ]);
    }

    public function accept(OfflineOperation $operation, SyncOfflineOperation $syncOfflineOperation): RedirectResponse
    {
        $syncOfflineOperation->resolve($operation, true);

        return to_route('sync-conflicts.index')->with('success', __('Operation applied.'));
    }

    public function discard(OfflineOperation $operation, SyncOfflineOperation $syncOfflineOperation): RedirectResponse
    {
        $syncOfflineOperation->resolve($operation, false);

        return to_route('sync-conflicts.index')->with('success', __('Operation discarded.'));
    }
}
