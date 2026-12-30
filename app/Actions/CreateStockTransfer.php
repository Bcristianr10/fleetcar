<?php

namespace App\Actions;

use App\Enums\ActivityActionEnum;
use App\Models\ActivityLog;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStockTransfer
{
    /**
     * Mueve repuestos entre talleres tomando primero lo más antiguo (FIFO) y conservando empresa y costo de cada entrada.
     * El stock nunca queda negativo.
     *
     * @param  list<array{item_id: int, company_id: int, quantity: string}>  $lines
     */
    public function handle(int $sourceId, int $destinationId, array $lines, User $user): StockTransfer
    {
        return DB::transaction(function () use ($sourceId, $destinationId, $lines, $user): StockTransfer {
            $transfer = StockTransfer::create([
                'source_workshop_id' => $sourceId,
                'destination_workshop_id' => $destinationId,
                'user_id' => $user->id,
                'date' => now(),
            ]);

            foreach ($lines as $line) {
                $layers = Stock::query()->forItem($line['item_id'])->where(['workshop_id' => $sourceId, 'company_id' => $line['company_id']])
                    ->where('available_quantity', '>', 0)->lockForUpdate()->get();
                $pending = $line['quantity'];

                throw_if($layers->reduce(fn (string $total, Stock $layer): string => bcadd($total, $layer->available_quantity, 3), '0.000') < $pending, ValidationException::withMessages([
                    'lines' => __('There is not enough stock to transfer.'),
                ]));

                foreach ($layers as $source) {
                    if (bccomp($pending, '0', 3) <= 0) {
                        break;
                    }

                    $moved = bccomp($source->available_quantity, $pending, 3) >= 0 ? $pending : $source->available_quantity;
                    $key = ['batch_id' => $source->batch_id, 'company_id' => $line['company_id']];
                    $source->update(['available_quantity' => bcsub($source->available_quantity, $moved, 3)]);

                    $destination = Stock::query()->where([...$key, 'workshop_id' => $destinationId])->lockForUpdate()->first();
                    $destination
                        ? $destination->update(['available_quantity' => bcadd($destination->available_quantity, $moved, 3)])
                        : Stock::create([...$key, 'workshop_id' => $destinationId, 'available_quantity' => $moved]);

                    $transfer->stockTransferLines()->create(['batch_id' => $source->batch_id, 'quantity' => $moved]);
                    $pending = bcsub($pending, $moved, 3);
                }
            }

            ActivityLog::record($transfer, ActivityActionEnum::Create, null, ['lines' => $lines]);

            return $transfer;
        });
    }
}