<?php

namespace App\Http\Controllers;

use App\Actions\Notifier;
use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ApprovalStatusEnum;
use App\Models\ActivityLog;
use App\Models\WarrantyApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Un supervisor autoriza trabajar internamente un equipo con garantía vigente. */
class WarrantyApprovalController extends Controller
{
    public function index(): View
    {
        return view('warranty-approvals.index', [
            'approvals' => WarrantyApproval::with(['vehicle', 'requestedBy'])->where('status', ApprovalStatusEnum::Pending)->oldest('requested_at')->get(),
        ]);
    }

    public function approve(Request $request, WarrantyApproval $approval): RedirectResponse
    {
        $this->resolve($request, $approval, ApprovalStatusEnum::Approved);

        return to_route('warranty-approvals.index')->with('success', __('Saved successfully.'));
    }

    public function reject(Request $request, WarrantyApproval $approval): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => __('Reason')])['reason'];
        $this->resolve($request, $approval, ApprovalStatusEnum::Rejected, $reason);

        return to_route('warranty-approvals.index')->with('success', __('Saved successfully.'));
    }

    private function resolve(Request $request, WarrantyApproval $approval, ApprovalStatusEnum $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($request, $approval, $status, $reason): void {
            $approval = WarrantyApproval::query()->lockForUpdate()->findOrFail($approval->id);

            abort_unless($approval->status === ApprovalStatusEnum::Pending, 409);

            $approval->update(['status' => $status, 'resolved_by_id' => $request->user()->id, 'resolved_at' => now(), 'rejection_reason' => $reason]);

            app(Notifier::class)->raise(AlertTypeEnum::WarrantyWorkResolved, $approval, trim(__('Your request to work on :plate under warranty is now :status.', [
                'plate' => $approval->vehicle->plate, 'status' => $status->label(),
            ]).' '.$reason), $approval->requestedBy);

            ActivityLog::record($approval, $status === ApprovalStatusEnum::Approved ? ActivityActionEnum::Approve : ActivityActionEnum::Reject);
        });
    }
}
