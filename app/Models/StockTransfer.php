<?php

namespace App\Models;

use Database\Factories\StockTransferFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['source_workshop_id', 'destination_workshop_id', 'user_id', 'date'])]
class StockTransfer extends Model
{
    /** @use HasFactory<StockTransferFactory> */
    use HasFactory;

    protected $table = 'stock_transfers';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'date' => 'datetime',
        ];
    }

    public function sourceWorkshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'source_workshop_id');
    }

    public function destinationWorkshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'destination_workshop_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function stockTransferLines(): HasMany
    {
        return $this->hasMany(StockTransferLine::class, 'stock_transfer_id');
    }
}
