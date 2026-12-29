<?php

namespace App\Mcp\Tools;

use App\Enums\PermissionsEnum;
use App\Models\Company;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Workshop;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Lists the stock currently available in the workshops, grouped by part (item), with the total quantity and each batch (workshop, company, expiry date). Use it for any question about parts, stock, quantities or what is in a workshop. Searches ignore case, accents and plurals. Read-only.')]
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

        $itemIds = $this->matchingIds(Item::class, ['name', 'code'], $data['search'] ?? null);
        $workshopIds = $this->matchingIds(Workshop::class, ['name'], $data['workshop'] ?? null);
        $companyIds = $this->matchingIds(Company::class, ['name'], $data['company'] ?? null);

        $items = Stock::query()->with(['batch.purchaseOrderLine.item', 'workshop', 'company'])
            ->where('available_quantity', '!=', 0)
            ->when($workshopIds !== null, fn ($query) => $query->whereIn('workshop_id', $workshopIds))
            ->when($companyIds !== null, fn ($query) => $query->whereIn('company_id', $companyIds))
            ->when($itemIds !== null, fn ($query) => $query->whereHas('batch.purchaseOrderLine', fn ($line) => $line->whereIn('item_id', $itemIds)))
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

        if ($items === []) {
            return Response::json([
                'count' => 0,
                'items' => [],
                'filters_applied' => array_filter($data),
                'message' => 'No stock matched these filters. That does not mean the part does not exist: retry with a single shorter keyword (for example the main noun), or call again without filters to list everything.',
            ]);
        }

        return Response::json(['count' => count($items), 'items' => $items]);
    }

    /**
     * Ids de los registros cuyas columnas contienen todas las palabras, sin importar mayúsculas, tildes ni plural.
     *
     * @param  class-string<Model>  $model
     * @param  array<int, string>  $columns
     * @return array<int, int>|null Null si no hay búsqueda.
     */
    private function matchingIds(string $model, array $columns, ?string $search): ?array
    {
        $terms = collect(preg_split('/\s+/', $this->normalize((string) $search), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $word): string => mb_strlen($word) > 3 ? rtrim($word, 's') : $word);

        if ($terms->isEmpty()) {
            return null;
        }

        return $model::query()->get(['id', ...$columns])
            ->filter(fn (Model $record): bool => $terms->every(fn (string $term): bool => str_contains($this->normalize(implode(' ', $record->only($columns))), $term)))
            ->pluck('id')->all();
    }

    private function normalize(string $text): string
    {
        return (string) Str::of($text)->lower()->ascii();
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Part name or code, one or two keywords in Spanish (for example "filtro aceite" or "llanta"). Singular or plural both work; accents are optional. Omit it to list all parts.'),
            'workshop' => $schema->string()->description('Only stock in this workshop. Part of the name is enough.'),
            'company' => $schema->string()->description('Only stock owned by this company. Part of the name is enough.'),
            'limit' => $schema->integer()->description('Maximum number of parts to return (default 50, max 200).'),
        ];
    }
}
