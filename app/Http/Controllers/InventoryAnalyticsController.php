<?php

namespace App\Http\Controllers;

use App\Models\HistoricalPartUsage;
use App\Models\MaterialIssueLine;
use App\Models\Stock;
use App\Models\Workshop;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Rotación de piezas: una gráfica por pestaña para no recargar la pantalla. */
class InventoryAnalyticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'tab' => ['nullable', 'in:stock,issued,equipment'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'rotation' => ['nullable', 'in:high,all'],
            'workshop_id' => ['nullable', 'integer'],
        ]);
        $tab = $filters['tab'] ?? 'stock';
        $from = CarbonImmutable::parse($filters['from'] ?? today()->subDays(90), 'America/Bogota')->startOfDay();
        $to = CarbonImmutable::parse($filters['to'] ?? today(), 'America/Bogota')->endOfDay();
        $highOnly = ($filters['rotation'] ?? 'high') === 'high';

        return view('analytics.index', [
            'tab' => $tab,
            'from' => $from,
            'to' => $to,
            'highOnly' => $highOnly,
            'rows' => match ($tab) {
                'stock' => $this->stock($highOnly, $request->integer('workshop_id')),
                default => $this->issued($tab, $highOnly, $from, $to, $request->query('category')),
            },
            'workshops' => Workshop::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** @return Collection<int, array{label: string, value: float, unit: string}> */
    private function stock(bool $highOnly, int $workshopId): Collection
    {
        return Stock::with('batch.purchaseOrderLine.item')
            ->when($workshopId, fn ($query) => $query->where('workshop_id', $workshopId))
            ->when($highOnly, fn ($query) => $query->whereHas('batch.purchaseOrderLine.item', fn ($query) => $query->where('is_high_rotation', true)))
            ->get()
            ->groupBy(fn (Stock $stock): int => $stock->batch->purchaseOrderLine->item_id)
            ->map(function (Collection $stocks): array {
                $item = $stocks->first()->batch->purchaseOrderLine->item;

                return ['label' => $item->name, 'value' => round((float) $stocks->sum('available_quantity'), 3), 'unit' => $item->unit];
            })
            ->sortByDesc('value')->values();
    }

    /**
     * Salidas netas de devoluciones: por pieza (cantidad) o por equipo (número de cambios).
     *
     * @return Collection<int, array{label: string, value: float, unit: string}>
     */
    private function issued(string $tab, bool $highOnly, CarbonImmutable $from, CarbonImmutable $to, ?string $category): Collection
    {
        $lines = MaterialIssueLine::with(['materialReturnLines', 'batch.purchaseOrderLine.item', 'materialIssue.serviceOrder.serviceRequest.vehicle'])
            ->whereHas('materialIssue', fn ($query) => $query->whereBetween('date', [$from->utc(), $to->utc()]))
            ->when($highOnly, fn ($query) => $query->whereHas('batch.purchaseOrderLine.item', fn ($query) => $query->where('is_high_rotation', true)))
            ->when($category, fn ($query) => $query->whereHas('materialIssue.serviceOrder.serviceRequest.vehicle', fn ($query) => $query->ofCategory($category)))
            ->get()
            ->map(fn (MaterialIssueLine $line): array => [
                'item' => $line->batch->purchaseOrderLine->item,
                'vehicle' => $line->materialIssue->serviceOrder->serviceRequest->vehicle,
                'quantity' => (float) $line->quantity - (float) $line->materialReturnLines->sum('quantity'),
            ])
            ->filter(fn (array $line): bool => $line['quantity'] > 0)
            ->concat(HistoricalPartUsage::with(['item', 'vehicle'])
                ->whereDate('used_on', '>=', $from->toDateString())->whereDate('used_on', '<=', $to->toDateString())
                ->when($highOnly, fn ($query) => $query->whereHas('item', fn ($query) => $query->where('is_high_rotation', true)))
                ->when($category, fn ($query) => $query->whereHas('vehicle', fn ($query) => $query->ofCategory($category)))
                ->get()
                ->map(fn (HistoricalPartUsage $usage): array => ['item' => $usage->item, 'vehicle' => $usage->vehicle, 'quantity' => (float) $usage->quantity]));
        return $lines->groupBy(fn (array $line): int => $tab === 'equipment' ? $line['vehicle']->id : $line['item']->id)
            ->map(fn (Collection $group): array => $tab === 'equipment'
                ? ['label' => $group->first()['vehicle']->plate, 'value' => $group->count(), 'unit' => __('changes')]
                : ['label' => $group->first()['item']->name, 'value' => round($group->sum('quantity'), 3), 'unit' => $group->first()['item']->unit])
            ->sortByDesc('value')->values();
    }
}
