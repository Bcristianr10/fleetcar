<?php

namespace App\Models;

use App\Enums\PartAlertCriterionEnum;
use Database\Factories\PartAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['alert_id', 'vehicle_id', 'material_issue_line_id', 'installed_on', 'base_km', 'target_km', 'criterion'])]
class PartAlert extends Model
{
    /** @use HasFactory<PartAlertFactory> */
    use HasFactory;

    protected $table = 'part_alerts';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'alert_id';

    protected function casts(): array
    {
        return [
            'installed_on' => 'date',
            'base_km' => 'integer',
            'target_km' => 'integer',
            'criterion' => PartAlertCriterionEnum::class,
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class, 'alert_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function materialIssueLine(): BelongsTo
    {
        return $this->belongsTo(MaterialIssueLine::class, 'material_issue_line_id');
    }
}
