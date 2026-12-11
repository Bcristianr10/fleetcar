<?php

namespace App\Models;

use App\Enums\AssetCategoryEnum;
use Database\Factories\IndicatorValueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['indicator_id', 'workshop_id', 'company_id', 'vehicle_id', 'vehicle_category', 'period', 'value'])]
class IndicatorValue extends Model
{
    /** @use HasFactory<IndicatorValueFactory> */
    use HasFactory;

    protected $table = 'indicator_values';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'period' => 'date',
            'vehicle_category' => AssetCategoryEnum::class,
            'value' => 'decimal:2',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class, 'indicator_id');
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class, 'workshop_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
