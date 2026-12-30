<?php

namespace App\Mcp\Tools;

use App\Enums\ChecklistResultEnum;
use App\Enums\PermissionsEnum;
use App\Mcp\Concerns\DescribesServiceOrders;
use App\Models\MaterialIssueLine;
use App\Models\Pause;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderChecklist;
use App\Models\ServiceOrderExternalExpense;
use App\Models\ServiceOrderLabor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Returns the full detail of ONE service order by its number: summary, labor tasks, pauses, parts used, inspection checklists and external expenses. Costs and prices are included only for users allowed to see them. Use list-service-orders-tool first when you only have a vehicle or filters. Read-only. Keywords (es): detalle de la orden, orden de servicio, repuestos usados, pausas, checklist, mano de obra, gastos externos.')]
#[IsReadOnly]
class GetServiceOrderTool extends Tool
{
    use DescribesServiceOrders;

    /** Solo aparece en el catálogo de quien tiene el permiso. */
    public function shouldRegister(): bool
    {
        return (bool) auth()->user()?->can(PermissionsEnum::ViewServiceOrders->value);
    }

    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user?->active || ! $user->can(PermissionsEnum::ViewServiceOrders->value)) {
            return Response::error(__('You do not have permission to view the service orders.'));
        }

        $data = $request->validate(['number' => ['required', 'string', 'max:30']]);
        $order = ($id = $this->orderIdFromNumber($data['number'])) ? ServiceOrder::query()->find($id) : null;

        if (! $order?->serviceRequest->isVisibleTo($user)) {
            return Response::error('Service order not found. Check the number with list-service-orders-tool.');
        }

        $order->load(['serviceRequest.vehicle', 'serviceRequest.mechanic', 'workshop', 'labors.jobType', 'pauses', 'materialIssues.materialIssueLines.batch.purchaseOrderLine.item',
            'serviceOrderChecklists.template', 'serviceOrderChecklists.answers.item', 'externalExpenses.supplier']);

        $seesCosts = $user->seesAllServiceOrders();

        return Response::json([
            'order' => $this->orderSummary($order, $user),
            'labors' => $order->labors->map(fn (ServiceOrderLabor $labor): array => array_filter([
                'job' => $labor->jobType?->name,
                'status' => $labor->status->value,
                'note' => $labor->note,
                'completed_at' => $labor->completed_at?->toIso8601String(),
                'applied_rate' => $seesCosts ? $labor->applied_rate : null,
            ], fn ($value) => $value !== null))->values()->all(),
            'pauses' => $order->pauses->map(fn (Pause $pause): array => [
                'reason' => $pause->reason instanceof \BackedEnum ? $pause->reason->value : $pause->reason,
                'started_at' => $pause->started_at?->toIso8601String(),
                'finished_at' => $pause->finished_at?->toIso8601String(),
            ])->values()->all(),
            'parts_used' => $order->materialIssues->flatMap->materialIssueLines->map(fn (MaterialIssueLine $line): array => array_filter([
                'code' => $line->batch?->purchaseOrderLine?->item?->code,
                'name' => $line->batch?->purchaseOrderLine?->item?->name,
                'quantity' => $line->quantity,
                'unit_cost' => $seesCosts ? $line->unit_cost : null,
            ], fn ($value) => $value !== null))->values()->all(),
            'checklists' => $order->serviceOrderChecklists->map(fn (ServiceOrderChecklist $checklist): array => [
                'stage' => $checklist->stage->value,
                'template' => $checklist->template?->name,
                'date' => $checklist->date?->toIso8601String(),
                'ok' => $checklist->answers->where('result', ChecklistResultEnum::Ok)->count(),
                'not_applicable' => $checklist->answers->where('result', ChecklistResultEnum::NotApplicable)->count(),
                'failures' => $checklist->answers->where('result', ChecklistResultEnum::Failure)
                    ->map(fn ($answer): array => ['item' => $answer->item?->description, 'note' => $answer->note])->values()->all(),
            ])->values()->all(),
            'external_expenses' => $order->externalExpenses->map(fn (ServiceOrderExternalExpense $expense): array => array_filter([
                'description' => $expense->description,
                'supplier' => $expense->supplier?->name,
                'status' => $expense->status->value,
                'invoice_number' => $expense->invoice_number,
                'amount' => $seesCosts ? $expense->amount : null,
            ], fn ($value) => $value !== null))->values()->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->string()->required()->description('Order number as shown in the app (for example 2026112301) or just its id.'),
        ];
    }
}
