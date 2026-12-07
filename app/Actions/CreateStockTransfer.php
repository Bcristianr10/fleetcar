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
     * Mueve lotes entre talleres conservando empresa, costo y fechas. El stock nunca queda negativo.
     *
     * @param  list<array{batch_id: int, company_id: int, quantity: string}>  $lines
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
                $key = ['batch_id' => $line['batch_id'], 'company_id' => $line['company_id']];
                $source = Stock::query()->where([...$key, 'workshop_id' => $sourceId])->lockForUpdate()->first();

                throw_if(! $source || bccomp($source->available_quantity, $line['quantity'], 3) < 0, ValidationException::withMessages([
                    'lines' => __('There is not enough stock for batch #:batch.', ['batch' => $line['batch_id']]),
                ]));

                $source->update(['available_quantity' => bcsub($source->available_quantity, $line['quantity'], 3)]);

                $destination = Stock::query()->where([...$key, 'workshop_id' => $destinationId])->lockForUpdate()->first();
                $destination
                    ? $destination->update(['available_quantity' => bcadd($destination->available_quantity, $line['quantity'], 3)])
                    : Stock::create([...$key, 'workshop_id' => $destinationId, 'available_quantity' => $line['quantity']]);

                $transfer->stockTransferLines()->create(['batch_id' => $line['batch_id'], 'quantity' => $line['quantity']]);
            }

            ActivityLog::record($transfer, ActivityActionEnum::Create, null, ['lines' => $lines]);

            return $transfer;
        });
    }
}
