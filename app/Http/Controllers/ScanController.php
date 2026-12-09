<?php

namespace App\Http\Controllers;

use App\Enums\PermissionsEnum;
use App\Actions\RegisterGoodsReceipt;
use App\Enums\ScanCodeTypeEnum;
use App\Helpers\Ean13;
use App\Models\Batch;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\ScanCode;
use App\Models\Stock;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/** Lectura de códigos y etiquetas QR de vehículos, lotes y artículos. */
class ScanController extends Controller
{
    public function index(Request $request): View
    {
        $code = $request->string('code')->trim()->upper()->value();
        $scan = $code === '' ? null : ScanCode::where(['code' => $code, 'active' => true])->first();
        $record = $scan ? $this->find($scan->type, $scan->reference_id) : null;
        $type = $scan?->type;

        if (! $record && $code !== '' && $item = Item::where('code', $code)->first() ?? (Ean13::idFrom($code) ? Item::whereNull('code')->find(Ean13::idFrom($code)) : null)) {
            [$type, $record] = [ScanCodeTypeEnum::Item, $item];
        }

        $isItem = $type === ScanCodeTypeEnum::Item;

        return view('scan.index', [
            'code' => $code,
            'type' => $record ? $type : null,
            'record' => $record,
            'stocks' => $record && $type !== ScanCodeTypeEnum::Vehicle
                ? Stock::with(['workshop', 'company', 'batch.purchaseOrderLine.item'])
                    ->where('available_quantity', '!=', 0)
                    ->whereHas('batch', fn ($query) => $type === ScanCodeTypeEnum::Batch
                        ? $query->whereKey($record->id)
                        : $query->whereHas('purchaseOrderLine', fn ($line) => $line->where('item_id', $record->id)))
                    ->get()
                : collect(),
            'openLines' => $isItem && $record
                ? PurchaseOrderLine::with(['purchaseOrder.supplier', 'purchaseOrder.workshop', 'batches'])
                    ->where('item_id', $record->id)
                    ->whereHas('purchaseOrder', fn ($order) => $order->receivableBy($request->user()))
                    ->get()
                : collect(),
        ]);
    }

    /** Ingreso de una cantidad de un artículo escaneado contra una línea de orden de compra abierta. */
    public function receive(Request $request, RegisterGoodsReceipt $registerGoodsReceipt): RedirectResponse
    {
        $data = $request->validate([
            'line_id' => ['required', 'integer', 'exists:purchase_order_lines,id'],
            'quantity' => ['required', 'decimal:0,3', 'gt:0', 'max:999999999'],
            'actual_unit_cost' => ['required', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'code' => ['nullable', 'string', 'max:60'],
        ]);
        $line = PurchaseOrderLine::with('purchaseOrder')->findOrFail($data['line_id']);

        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($line->purchase_order_id)->exists(), 403);

        $registerGoodsReceipt->handle($line->purchaseOrder, [$line->id => $data], $request->user());

        return to_route('scan.index', ['code' => $data['code'] ?? null])->with('success', __('Receipt registered.'));
    }
    public function label(Request $request, string $type, int $id): View
    {
        $type = ScanCodeTypeEnum::tryFrom(str($type)->upper()->value()) ?? abort(404);
        $user = $request->user();

        abort_unless($user->can(PermissionsEnum::ScanCodes->value)
            || $user->can(($type === ScanCodeTypeEnum::Vehicle ? PermissionsEnum::ViewVehicles : PermissionsEnum::ViewInventory)->value)
            || ($type === ScanCodeTypeEnum::Item && $user->can(PermissionsEnum::ManageItems->value)), 403);

        $record = $this->find($type, $id) ?? abort(404);

        return view('scan.label', ['type' => $type, ...$this->makeLabel($type, $record)]);
    }

    /** Todas las etiquetas de los lotes de una recepción, para imprimirlas juntas. */
    public function receipt(GoodsReceipt $receipt): View
    {
        return view('scan.labels', [
            'receipt' => $receipt,
            'labels' => $receipt->batches()->with('purchaseOrderLine.item')->get()->map(fn (Batch $batch): array => $this->makeLabel(ScanCodeTypeEnum::Batch, $batch)),
        ]);
    }

    /** @return array{title: string, code: string, qr: mixed, barcode: ?string} */
    private function makeLabel(ScanCodeTypeEnum $type, Model $record): array
    {
        $isItem = $type === ScanCodeTypeEnum::Item;
        $code = $isItem
            ? ($record->code ?: Ean13::fromId($record->getKey()))
            : ScanCode::firstOrCreate(['type' => $type, 'code' => "FC-{$type->value[0]}-{$record->getKey()}"], ['reference_id' => $record->getKey(), 'active' => true])->code;

        return [
            'title' => $this->title($type, $record),
            'code' => $code,
            'qr' => QrCode::format('svg')->size(240)->margin(1)->generate($code),
            'barcode' => $isItem ? Ean13::svg($code) : null,
        ];
    }
    private function find(ScanCodeTypeEnum $type, int $id): ?Model
    {
        return match ($type) {
            ScanCodeTypeEnum::Vehicle => Vehicle::find($id),
            ScanCodeTypeEnum::Batch => Batch::with('purchaseOrderLine.item')->find($id),
            ScanCodeTypeEnum::Item => Item::find($id),
        };
    }

    private function title(ScanCodeTypeEnum $type, Model $record): string
    {
        return match ($type) {
            ScanCodeTypeEnum::Vehicle => $record->plate,
            ScanCodeTypeEnum::Batch => "{$record->purchaseOrderLine->item->name} · #{$record->id}",
            ScanCodeTypeEnum::Item => $record->name,
        };
    }
}
