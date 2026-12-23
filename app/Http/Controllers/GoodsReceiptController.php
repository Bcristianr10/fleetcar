<?php

namespace App\Http\Controllers;

use App\Actions\RegisterGoodsReceipt;
use App\Enums\ActivityActionEnum;
use App\Enums\PartDestinationEnum;
use App\Models\ActivityLog;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptAttachment;
use Illuminate\Http\UploadedFile;
use App\Models\Vehicle;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\PurchaseOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function index(Request $request): View
    {
        return view('receipts.index', [
            'orders' => PurchaseOrder::query()->receivableBy($request->user())->with(['supplier', 'company', 'workshop'])->oldest('id')->get(),
        ]);
    }

    public function create(Request $request, PurchaseOrder $purchase): View
    {
        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($purchase->id)->exists(), 403);

        return view('receipts.form', [
            'order' => $purchase->load(['supplier', 'workshop', 'purchaseOrderLines.item', 'purchaseOrderLines.batches', 'purchaseOrderLines.vehicle']),
            'vehicles' => Vehicle::where('company_id', $purchase->company_id)->orderBy('plate')->pluck('plate', 'id'),
        ]);
    }

    public function invoice(GoodsReceiptAttachment $attachment): StreamedResponse
    {
        return Storage::disk($attachment->disk)->response($attachment->file_url);
    }

    public function destroyInvoice(Request $request, GoodsReceiptAttachment $attachment): RedirectResponse
    {
        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($attachment->goodsReceipt->purchase_order_id)->exists(), 403);

        DB::transaction(function () use ($attachment): void {
            ActivityLog::record($attachment->goodsReceipt, ActivityActionEnum::Update, ['invoice' => $attachment->original_name], ['invoice' => null]);
            $attachment->delete();
        });
        Storage::disk($attachment->disk)->delete($attachment->file_url);

        return back()->with('success', __('Deleted successfully.'));
    }

    public function store(Request $request, PurchaseOrder $purchase, RegisterGoodsReceipt $registerGoodsReceipt): RedirectResponse
    {
        abort_unless(PurchaseOrder::receivableBy($request->user())->whereKey($purchase->id)->exists(), 403);

        // Un doble envío (mala señal, doble clic) no registra la recepción dos veces.
        $token = (string) $request->input('token');
        abort_if($token !== '' && Cache::has("receipt:{$purchase->id}:{$token}"), 409);

        $data = $request->validate([
            'reference' => ['nullable', 'string', 'max:100'],
            'invoice_date' => ['nullable', 'date', 'before_or_equal:today'],
            'invoice' => ['nullable', 'array'],
            'invoice.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            'lines.*.destination_ref' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail) use ($purchase): void {
                if ($value !== PartDestinationEnum::Stock->value && ! Vehicle::whereKey($value)->where('company_id', $purchase->company_id)->exists()) {
                    $fail(__('That equipment does not belong to the selected company.'));
                }
            }],
            'lines' => ['required', 'array'],
            'lines.*.quantity' => ['nullable', 'decimal:0,3', 'min:0', 'max:999999999'],
            'lines.*.actual_unit_cost' => ['nullable', 'required_unless:lines.*.quantity,null,0', 'decimal:0,4', 'min:0', 'max:999999999999'],
        ], attributes: ['reference' => __('Invoice or container number'), 'invoice_date' => __('Invoice date'), 'invoice' => __('Invoice')]);
        $lines = $data['lines'];

        $received = collect($lines)->filter(fn (array $line): bool => (float) ($line['quantity'] ?? 0) > 0);

        throw_if($received->isEmpty(), ValidationException::withMessages(['lines' => __('Enter at least one received quantity.')]));
        throw_if($received->contains(fn (array $line): bool => blank($line['actual_unit_cost'] ?? null)), ValidationException::withMessages([
            'lines' => __('Enter the actual cost of every received line.'),
        ]));

        $files = collect($request->file('invoice', []))->map(fn (UploadedFile $file): array => [
            'file_url' => $file->store("receipts/{$purchase->id}", config('filesystems.uploads_disk')),
            'disk' => config('filesystems.uploads_disk'),
            'original_name' => str($file->getClientOriginalName())->limit(200, '')->value(),
        ])->all();

        try {
            $registerGoodsReceipt->handle($purchase, $lines, $request->user(), [
                'reference' => $data['reference'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? null,
            ], $files);
        } catch (Throwable $exception) {
            // Si la recepción falla, las facturas ya subidas no quedan huérfanas en el disco.
            collect($files)->each(fn (array $file) => Storage::disk($file['disk'])->delete($file['file_url']));

            throw $exception;
        }
        $token !== '' && Cache::put("receipt:{$purchase->id}:{$token}", 1, now()->addMinutes(10));

        return to_route('purchases.show', $purchase)->with('success', __('Receipt registered.'));
    }
}
