<?php

namespace App\Http\Controllers;

use App\Enums\PermissionsEnum;
use App\Enums\ScanCodeTypeEnum;
use App\Models\Batch;
use App\Models\Item;
use App\Models\ScanCode;
use App\Models\Stock;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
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

        return view('scan.index', [
            'code' => $code,
            'scan' => $record ? $scan : null,
            'record' => $record,
            'stocks' => $record && $scan->type !== ScanCodeTypeEnum::Vehicle
                ? Stock::with(['workshop', 'company', 'batch.purchaseOrderLine.item'])
                    ->where('available_quantity', '!=', 0)
                    ->whereHas('batch', fn ($query) => $scan->type === ScanCodeTypeEnum::Batch
                        ? $query->whereKey($record->id)
                        : $query->whereHas('purchaseOrderLine', fn ($line) => $line->where('item_id', $record->id)))
                    ->get()
                : collect(),
        ]);
    }

    public function label(Request $request, string $type, int $id): View
    {
        $type = ScanCodeTypeEnum::tryFrom(str($type)->upper()->value()) ?? abort(404);
        $user = $request->user();

        abort_unless($user->can(PermissionsEnum::ScanCodes->value)
            || $user->can(($type === ScanCodeTypeEnum::Vehicle ? PermissionsEnum::ViewVehicles : PermissionsEnum::ViewInventory)->value)
            || ($type === ScanCodeTypeEnum::Item && $user->can(PermissionsEnum::ManageItems->value)), 403);

        $record = $this->find($type, $id) ?? abort(404);
        $scan = ScanCode::firstOrCreate(['type' => $type, 'code' => "FC-{$type->value[0]}-{$id}"], ['reference_id' => $id, 'active' => true]);

        return view('scan.label', [
            'type' => $type,
            'title' => $this->title($type, $record),
            'code' => $scan->code,
            'qr' => QrCode::format('svg')->size(240)->margin(1)->generate($scan->code),
        ]);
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
