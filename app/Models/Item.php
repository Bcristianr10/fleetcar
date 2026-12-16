<?php

namespace App\Models;

use App\Enums\ItemTypeEnum;
use App\Helpers\Ean13;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'type', 'unit', 'lifespan_km', 'lifespan_days', 'warning_km', 'warning_days', 'is_high_rotation'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    protected $table = 'items';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'type' => ItemTypeEnum::class,
            'lifespan_km' => 'integer',
            'lifespan_days' => 'integer',
            'warning_km' => 'integer',
            'warning_days' => 'integer',
            'is_high_rotation' => 'boolean',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => blank($value) ? null : Ean13::normalize(trim($value)));
    }

    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'item_id');
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'item_supplier');
    }
}
