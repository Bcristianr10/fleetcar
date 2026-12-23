<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Enums\PaymentTermsEnum;
use App\Enums\PurchaseOrderStatusEnum;
use App\Models\ActivityLog;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterGoodsReceipt
{
    /**
     * Crea un lote por línea recibida y lo suma al stock. Se permite recibir más de lo pedido.
     *
     * @param  array<int, array<string, mixed>>  $lines  indexadas por id de línea de la orden
     * @param  array<string, mixed>  $header  factura o contenedor de la recepción
     * @param  list<array{file_url: string, disk: string, original_name?: ?string}>  $files  fotos o archivos de las facturas
     */
    public function handle(PurchaseOrder $order, array $lines, User $user, array $header = [], array $files = []): GoodsReceipt
    {
        return DB::transaction(function () use ($order, $lines, $user, $header, $files): GoodsReceipt {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);

            throw_unless($order->isReceivable(), ValidationException::withMessages([
                'status' => __('Only approved or partial purchase orders can be received.'),
            ]));

            $receipt = $order->goodsReceipts()->create([...$header, 'received_by' => $user->id, 'received_at' => now()]);
            $receipt->attachments()->createMany($files);

            foreach ($order->purchaseOrderLines as $line) {
                $input = $lines[$line->id] ?? [];

                if (bccomp((string) ($input['quantity'] ?? '0'), '0', 3) <= 0) {
                    continue;
                }

                if (filled($input['destination_ref'] ?? null) && $line->destination === null) {
                    $line->update(app(PurchaseOrderActions::class)->destination($input['destination_ref']));
                }

                throw_if($order->payment_terms === PaymentTermsEnum::Credit && $line->destination === null, ValidationException::withMessages([
                    'lines' => __('Credit purchases need a plate or "Contingency / Stock" on every line.'),
                ]));

                // Se compra por empaque y se guarda por unidad: 1 caja de 100 a $12 entra como 100 unidades a $0.12.
                $units = bcmul((string) $input['quantity'], $line->conversion_factor, 3);
                $batch = $receipt->batches()->create([
                    'purchase_order_line_id' => $line->id,
                    'received_quantity' => $units,
                    'actual_unit_cost' => bcdiv((string) $input['actual_unit_cost'], $line->conversion_factor, 4),
                ]);

                Stock::create([
                    'batch_id' => $batch->id,
                    'workshop_id' => $order->workshop_id,
                    'company_id' => $order->company_id,
                    'available_quantity' => $units,
                ]);
            }

            $isComplete = $order->purchaseOrderLines()->get()
                ->every(fn ($line): bool => bccomp($line->receivedQuantity(), $line->ordered_quantity, 3) >= 0);
            $old = ['status' => $order->status->value];
            $order->update(['status' => $isComplete ? PurchaseOrderStatusEnum::Closed : PurchaseOrderStatusEnum::Partial]);

            ActivityLog::record($order, ActivityActionEnum::Update, $old, ['status' => $order->status->value, 'goods_receipt_id' => $receipt->id]);

            return $receipt;
        });
    }
}
