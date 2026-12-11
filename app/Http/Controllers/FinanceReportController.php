<?php

namespace App\Http\Controllers;

use App\Enums\PartDestinationEnum;
use App\Enums\PaymentTermsEnum;
use App\Models\Batch;
use App\Models\MaterialIssueLine;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Conciliación del corte mensual: lo recibido a crédito, para qué equipo era y dónde se usó. */
class FinanceReportController extends Controller
{
    public function index(Request $request): View
    {
        $month = $this->month($request);
        $rows = $this->rows($request, $month);

        return view('finance.index', [
            'month' => $month,
            'rows' => $rows,
            'totals' => $rows->groupBy('supplier')->map(fn (Collection $group): float => $group->sum('total')),
            'suppliers' => Supplier::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->month($request);
        $rows = $this->rows($request, $month);

        return response()->streamDownload(function () use ($rows): void {
            // El BOM hace que Excel lea bien los acentos.
            echo "\xEF\xBB\xBF";
            $output = fopen('php://output', 'w');
            $line = fn (array $values) => fputcsv($output, array_map(fn (mixed $value): mixed => is_string($value) && preg_match('/^[=+\-@]/', $value) === 1 ? "'{$value}" : $value, $values), ';', '"', '');
            $line([__('Supplier'), __('Date'), __('Invoice or container number'), __('Purchase order'), __('Item'), __('Quantity'), __('Unit cost'), __('Total'), __('Destination'), __('Used on'), __('Still in stock')]);

            foreach ($rows as $row) {
                $line([$row['supplier'], $row['date'], $row['reference'], $row['order'], $row['item'], $row['quantity'], $row['unit_cost'], $row['total'], $row['destination'], $row['used'], $row['stock']]);
            }

            fclose($output);
        }, "finance-{$month->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }

    private function month(Request $request): CarbonImmutable
    {
        $month = (string) $request->query('month');

        // El "!" evita que el día de hoy desborde a un mes más corto.
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month) === 1 ? CarbonImmutable::createFromFormat('!Y-m', $month) : CarbonImmutable::today()->startOfMonth();
    }

    /** @return Collection<int, array<string, mixed>> una fila por lote recibido a crédito */
    private function rows(Request $request, CarbonImmutable $month): Collection
    {
        // El corte es por el mes local; las fechas se guardan en UTC.
        $start = CarbonImmutable::parse($month->format('Y-m-01'), 'America/Bogota');
        $category = $request->query('category');

        $batches = Batch::with(['goodsReceipt', 'stocks', 'purchaseOrderLine.item', 'purchaseOrderLine.vehicle', 'purchaseOrderLine.purchaseOrder.supplier'])
            ->whereHas('goodsReceipt', fn ($query) => $query->whereBetween('received_at', [$start->utc(), $start->endOfMonth()->utc()]))
            ->whereHas('purchaseOrderLine.purchaseOrder', fn ($query) => $query->where('payment_terms', PaymentTermsEnum::Credit)
                ->when($request->integer('supplier_id'), fn ($query, int $id) => $query->where('supplier_id', $id)))
            ->get();

        $usage = MaterialIssueLine::with(['materialReturnLines', 'materialIssue.serviceOrder.serviceRequest.vehicle'])
            ->whereIn('batch_id', $batches->modelKeys())->get()->groupBy('batch_id');

        return $batches->map(function (Batch $batch) use ($usage): array {
            $line = $batch->purchaseOrderLine;
            // Cantidad que cada equipo realmente se quedó.
            $used = $usage->get($batch->id, collect())
                ->groupBy(fn (MaterialIssueLine $issue): int => $issue->materialIssue->serviceOrder->serviceRequest->vehicle_id)
                ->map(fn (Collection $issues): array => [
                    'vehicle' => $issues->first()->materialIssue->serviceOrder->serviceRequest->vehicle,
                    'quantity' => $issues->sum(fn (MaterialIssueLine $issue): float => (float) $issue->quantity - (float) $issue->materialReturnLines->sum('quantity')),
                ])->filter(fn (array $use): bool => $use['quantity'] > 0);

            return [
                'supplier' => $line->purchaseOrder->supplier->name,
                'date' => $batch->goodsReceipt->received_at->timezone('America/Bogota')->format('d/m/Y'),
                'reference' => $batch->goodsReceipt->reference,
                'order' => $line->purchase_order_id,
                'item' => $line->item->name,
                'quantity' => (float) $batch->received_quantity,
                'unit_cost' => (float) $batch->actual_unit_cost,
                'total' => round((float) $batch->received_quantity * (float) $batch->actual_unit_cost, 2),
                'destination' => $line->vehicle?->plate ?? ($line->destination ?? PartDestinationEnum::Stock)->label(),
                'used' => $used->map(fn (array $use): string => "{$use['vehicle']->plate} ({$use['quantity']})")->implode(', '),
                'stock' => (float) $batch->stocks->sum('available_quantity'),
                'categories' => $used->pluck('vehicle.category')->push($line->vehicle?->category)->filter()->map->value->all(),
            ];
        })
            ->when($category, fn (Collection $rows) => $rows->filter(fn (array $row): bool => $category === 'UNSET' ? $row['categories'] === [] : in_array($category, $row['categories'], true)))
            ->sortBy([['supplier', 'asc'], ['order', 'asc']])->values();
    }
}
