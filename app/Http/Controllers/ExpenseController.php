<?php

namespace App\Http\Controllers;

use App\Enums\ActivityActionEnum;
use App\Enums\ExpenseStatusEnum;
use App\Models\ActivityLog;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderExternalExpense;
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
        ]);
    }

    public function approve(Request $request, ServiceOrderExternalExpense $expense): RedirectResponse
    {
        $this->resolve($request, $expense, ExpenseStatusEnum::Approved);

        return to_route('expenses.index')->with('success', __('Expense approved.'));
    }

    public function reject(Request $request, ServiceOrderExternalExpense $expense): RedirectResponse
    {
        $this->resolve($request, $expense, ExpenseStatusEnum::Rejected);

        return to_route('expenses.index')->with('success', __('Expense rejected.'));
    }

    /** Solo lo aprobado suma al costo de la orden. */
    private function resolve(Request $request, ServiceOrderExternalExpense $expense, ExpenseStatusEnum $status): void
    {
        DB::transaction(function () use ($request, $expense, $status): void {
            $order = ServiceOrder::query()->lockForUpdate()->findOrFail($expense->service_order_id);
            $expense->refresh();

            abort_unless($expense->status === ExpenseStatusEnum::Pending, 409);

            $expense->update(['status' => $status, 'resolved_by_id' => $request->user()->id, 'resolved_at' => now()]);

            if ($status === ExpenseStatusEnum::Approved) {
                $order->update(['total_cost' => bcadd($order->total_cost, $expense->amount, 2)]);
            }

            ActivityLog::record($expense, $status === ExpenseStatusEnum::Approved ? ActivityActionEnum::Approve : ActivityActionEnum::Reject);
        });
    }
}
