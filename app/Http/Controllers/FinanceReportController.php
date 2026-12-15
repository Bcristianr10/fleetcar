<?php

namespace App\Http\Controllers;

use App\Enums\OwnershipEnum;
use App\Enums\PartDestinationEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\ServiceOrderStatusEnum;
use App\Models\AssetLoan;
use App\Models\Batch;
use App\Models\MaterialIssueLine;
use App\Models\ServiceOrder;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Conciliación del corte mensual: lo que se debe (compras a crédito, para qué equipo eran y dónde se usaron)
 * y lo que se ingresa (mantenimiento de equipos externos y alquileres).
 */
class FinanceReportController extends Controller
{
    private const array TABS = ['summary', 'credit', 'external', 'rentals'];

    public function index(Request $request): View
    {
        $month = $this->month($request);
        $credit = $this->rows($request, $month);
        $external = $this->externalMaintenance($request, $month);
        $rentals = $this->rentals($request, $month);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'summary';

        return view('finance.index', [
            'month' => $month,
            'tab' => $tab,
            'rows' => $credit,
            'external' => $external,
            'rentals' => $rentals,
            'totals' => $credit->groupBy('supplier')->map(fn (Collection $group): float => $group->sum('total')),
            'summary' => [
                'owed' => round($credit->sum('total'), 2),
                'maintenance' => round($external->sum('amount'), 2),
                'rentals' => round($rentals->where('kind', 'rental')->sum('amount'), 2),
                'damages' => round($rentals->where('kind', 'damage')->sum('amount'), 2),
            ],
            'suppliers' => Supplier::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->month($request);
        $tab = in_array($request->query('tab'), ['external', 'rentals'], true) ? $request->query('tab') : 'credit';

        [$header, $lines] = match ($tab) {
            'external' => [
                [__('Date'), __('Service order'), __('Vehicle'), __('Owner'), __('Job'), __('Amount')],
                $this->externalMaintenance($request, $month)->map(fn (array $row): array => [$row['date'], $row['order'], $row['vehicle'], $row['owner'], $row['jobs'], $row['amount']]),
            ],
            'rentals' => [
                [__('Date'), __('Vehicle'), __('Borrower'), __('Loan type'), __('Status'), __('Amount')],
                $this->rentals($request, $month)->map(fn (array $row): array => [$row['date'], $row['vehicle'], $row['borrower'], $row['type'], $row['status'], $row['amount']]),
            ],
            default => [
                [__('Supplier'), __('Date'), __('Invoice or container number'), __('Purchase order'), __('Item'), __('Quantity'), __('Unit cost'), __('Total'), __('Destination'), __('Used on'), __('Still in stock')],
                $this->rows($request, $month)->map(fn (array $row): array => [$row['supplier'], $row['date'], $row['reference'], $row['order'], $row['item'], $row['quantity'], $row['unit_cost'], $row['total'], $row['destination'], $row['used'], $row['stock']]),
            ],
        };

        return response()->streamDownload(function () use ($header, $lines): void {
            // El BOM hace que Excel lea bien los acentos.
            echo "\xEF\xBB\xBF";
            $output = fopen('php://output', 'w');
            $line = fn (array $values) => fputcsv($output, array_map(fn (mixed $value): mixed => is_string($value) && preg_match('/^[=+\-@]/', $value) === 1 ? "'{$value}" : $value, $values), ';', '"', '');
            $line($header);

            foreach ($lines as $values) {
                $line($values);
            }

            fclose($output);
        }, "finance-{$tab}-{$month->format('Y-m')}.csv", ['Content-Type' => 'text/csv']);
    }

    /**
     * Mantenimiento cerrado en el mes de equipos externos: lo que se cobra a su dueño.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function externalMaintenance(Request $request, CarbonImmutable $month): Collection
    {
        $start = CarbonImmutable::parse($month->format('Y-m-01'), 'America/Bogota');

        return ServiceOrder::with(['serviceRequest.vehicle.company', 'labors.jobType'])
            ->where('status', ServiceOrderStatusEnum::Closed)
            ->whereBetween('finished_at', [$start->utc(), $start->endOfMonth()->utc()])
            ->whereHas('serviceRequest.vehicle', fn ($query) => $query->where('ownership', OwnershipEnum::External)->ofCategory($request->query('category')))
            ->orderBy('finished_at')->get()
            ->map(fn (ServiceOrder $order): array => [
                'date' => $order->finished_at->timezone('America/Bogota')->format('d/m/Y'),
                'order' => $order->number,
                'order_id' => $order->id,
                'vehicle' => $order->serviceRequest->vehicle->plate,
                'owner' => $order->serviceRequest->vehicle->company->name,
                'jobs' => $order->labors->map(fn ($labor) => $labor->jobType->name)->implode(', '),
                'amount' => (float) ($order->real_cost ?? $order->total_cost),
            ]);
    }

    /**
     * Ingresos por préstamos: alquileres con salida en el mes y cargos por daños con regreso en el mes.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function rentals(Request $request, CarbonImmutable $month): Collection
    {
        $category = $request->query('category');
        $days = [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()];
        $damages = AssetLoan::with(['vehicle', 'loanType'])->where('damage_amount', '>', 0)->whereBetween('returned_on', $days)
            ->whereHas('vehicle', fn ($query) => $query->ofCategory($category))->get()
            ->map(fn (AssetLoan $loan): array => [
                'kind' => 'damage',
                'sort' => $loan->returned_on->toDateString(),
                'date' => $loan->returned_on->format('d/m/Y'),
                'loan_id' => $loan->id,
                'vehicle' => $loan->vehicle->plate,
                'borrower' => $loan->borrower_name,
                'type' => __('Damage charge'),
                'status' => __('Returned'),
                'amount' => (float) $loan->damage_amount,
            ]);

        return AssetLoan::with(['vehicle', 'loanType'])
            ->whereHas('loanType', fn ($query) => $query->where('is_rental', true))
            ->whereNotNull('rental_amount')
            ->whereBetween('out_on', $days)
            ->whereHas('vehicle', fn ($query) => $query->ofCategory($category))
            ->get()
            ->map(fn (AssetLoan $loan): array => [
                'kind' => 'rental',
                'sort' => $loan->out_on->toDateString(),
                'date' => $loan->out_on->format('d/m/Y'),
                'loan_id' => $loan->id,
                'vehicle' => $loan->vehicle->plate,
                'borrower' => $loan->borrower_name,
                'type' => $loan->loanType->name,
                'status' => $loan->returned_on ? __('Returned') : __('On loan'),
                'amount' => (float) $loan->rental_amount,
            ])
            ->concat($damages)->sortBy('sort')->values();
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
