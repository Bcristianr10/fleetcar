<?php

namespace App\Mcp\Tools;

use App\Enums\PermissionsEnum;
use App\Models\Stock;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists the available inventory grouped by item (part), with total quantity and its batches (workshop, company, expiry date). Read-only.')]
#[IsReadOnly]
class ListInventoryTool extends Tool
{
    public function handle(Request $request): Response
    {
        $user = $request->user();

        if (! $user?->active || ! $user->can(PermissionsEnum::ViewInventory->value)) {
            return Response::error(__('You do not have permission to view the inventory.'));
        }

        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'workshop' => ['nullable', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $items = Stock::query()->with(['batch.purchaseOrderLine.item', 'workshop', 'company'])
            ->where('available_quantity', '!=', 0)
            ->when($data['workshop'] ?? null, fn ($query, string $name) => $query->whereRelation('workshop', 'name', 'like', "%{$name}%"))
            ->when($data['company'] ?? null, fn ($query, string $name) => $query->whereRelation('company', 'name', 'like', "%{$name}%"))
            ->when($data['search'] ?? null, fn ($query, string $term) => $query->whereHas('batch.purchaseOrderLine.item', fn ($item) => $item->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->get()
            ->groupBy(fn (Stock $stock): int => $stock->batch->purchaseOrderLine->item->id)
            ->map(fn ($stocks): array => [
                'code' => $stocks->first()->batch->purchaseOrderLine->item->code,
                'name' => $stocks->first()->batch->purchaseOrderLine->item->name,
                'unit' => $stocks->first()->batch->purchaseOrderLine->item->unit,
                'total_quantity' => $stocks->reduce(fn (string $total, Stock $stock): string => bcadd($total, $stock->available_quantity, 3), '0.000'),
                'batches' => $stocks->map(fn (Stock $stock): array => [
                    'batch_id' => $stock->batch_id,
                    'workshop' => $stock->workshop?->name,
                    'company' => $stock->company?->name,
                    'available_quantity' => $stock->available_quantity,
                    'expires_on' => $stock->batch->expires_on?->toDateString(),
                ])->values()->all(),
            ])
            ->sortBy('name')->values()->take($data['limit'] ?? 50)->all();

        return Response::json(['count' => count($items), 'items' => $items]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part name or code to search for.'),
            'workshop' => $schema->string()->description('Filter by workshop name.'),
            'company' => $schema->string()->description('Filter by company name.'),
            'limit' => $schema->integer()->description('Maximum number of items (default 50, max 200).'),
        ];
    }
}
