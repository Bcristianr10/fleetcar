<?php

namespace App\Models;

use App\Enums\ItemTypeEnum;
use App\Helpers\Ean13;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'type', 'unit', 'lifespan_km', 'lifespan_days', 'warning_km', 'warning_days', 'is_high_rotation', 'item_category_id', 'margin_percent', 'purchase_unit', 'conversion_factor'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    protected $table = 'items';

    public $timestamps = false;

    protected $attributes = ['conversion_factor' => 1];

    protected function casts(): array
    {
        return [
            'type' => ItemTypeEnum::class,
            'lifespan_km' => 'integer',
            'lifespan_days' => 'integer',
            'warning_km' => 'integer',
            'warning_days' => 'integer',
            'is_high_rotation' => 'boolean',
            'margin_percent' => 'decimal:2',
            'conversion_factor' => 'decimal:3',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => blank($value) ? null : Ean13::normalize(trim($value)));
    }

    /** Porcentaje de ganancia: el del repuesto, si no el de su categoría y si no el global. */
    public function salesMargin(): string
    {
        return (string) ($this->margin_percent ?? $this->category?->margin_percent ?? SystemSetting::find('parts_margin_percent')?->value ?? 0);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'item_category_id');
    }

    public function purchaseOrderLines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class, 'item_id');
    }

    public function jobTypes(): BelongsToMany
    {
        return $this->belongsToMany(JobType::class, 'item_job_type');
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'item_supplier');
    }
}
