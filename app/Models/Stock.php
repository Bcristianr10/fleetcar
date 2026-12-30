<?php

namespace App\Models;

use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['batch_id', 'workshop_id', 'company_id', 'available_quantity'])]
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use HasFactory;

    protected $table = 'stocks';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'batch_id';

    protected function casts(): array
    {
        return [
            'available_quantity' => 'decimal:3',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /** Capas de un repuesto, de la más antigua a la más reciente (orden FIFO). */
    public function scopeForItem(Builder $query, int $itemId): Builder
    {
        return $query->whereHas('batch.purchaseOrderLine', fn ($line) => $line->where('item_id', $itemId))->orderBy('batch_id');
    }

    /** Eloquent no soporta llaves compuestas: se filtra por las tres columnas. */
    protected function setKeysForSaveQuery($query): Builder
    {
        return $query->where($this->only(['batch_id', 'workshop_id', 'company_id']));
    }

    protected function setKeysForSelectQuery($query): Builder
    {
        return $this->setKeysForSaveQuery($query);
    }
}
