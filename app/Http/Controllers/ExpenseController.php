<?php

namespace App\Http\Controllers;

use App\Actions\Notifier;
use App\Enums\ActivityActionEnum;
use App\Enums\AlertTypeEnum;
use App\Enums\ExpenseStatusEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderExternalExpense;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        return view('expenses.index', [
            'expenses' => ServiceOrderExternalExpense::with(['serviceOrder.serviceRequest.vehicle', 'registeredBy'])
                ->where('status', ExpenseStatusEnum::Pending)->oldest('registered_at')->get(),
            'threshold' => (float) SystemSetting::find('expense_approval_amount')?->value,
        ]);
    }

    public function approve(Request $request, ServiceOrderExternalExpense $expense): RedirectResponse
    {
        $this->resolve($request, $expense, ExpenseStatusEnum::Approved);

        return to_route('expenses.index')->with('success', __('Expense approved.'));
    }

    public function reject(Request $request, ServiceOrderExternalExpense $expense): RedirectResponse
    {
        $this->resolve($request, $expense, ExpenseStatusEnum::Rejected, $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => __('Reason')])['reason']);

        return to_route('expenses.index')->with('success', __('Expense rejected.'));
    }

    /** Solo lo aprobado suma al costo de la orden. */
    private function resolve(Request $request, ServiceOrderExternalExpense $expense, ExpenseStatusEnum $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($request, $expense, $status, $reason): void {
            $order = ServiceOrder::query()->lockForUpdate()->findOrFail($expense->service_order_id);
            $expense->refresh();

            abort_unless($expense->status === ExpenseStatusEnum::Pending, 409);
            // Un gasto aprobado no puede alterar el costo de una orden ya cerrada o anulada.
            abort_if($status === ExpenseStatusEnum::Approved && in_array($order->status, [ServiceOrderStatusEnum::Closed, ServiceOrderStatusEnum::Voided], true), 409);

            $expense->update(['status' => $status, 'resolved_by_id' => $request->user()->id, 'resolved_at' => now(), 'rejection_reason' => $reason]);

            app(Notifier::class)->raise(AlertTypeEnum::ExpenseResolved, $expense, trim(__('Your expense ":description" is now :status.', [
                'description' => $expense->description, 'status' => $status->label(),
            ]).' '.$reason), $expense->registeredBy);

            if ($status === ExpenseStatusEnum::Approved) {
                $order->update(['total_cost' => bcadd($order->total_cost, $expense->amount, 2)]);
            }

            ActivityLog::record($expense, $status === ExpenseStatusEnum::Approved ? ActivityActionEnum::Approve : ActivityActionEnum::Reject);
        });
    }
}
