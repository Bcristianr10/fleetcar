<?php

namespace App\Models;

use Database\Factories\AlertTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role;

#[Fillable(['code', 'name', 'target_role_id', 'lead_days', 'active'])]
class AlertType extends Model
{
    /** @use HasFactory<AlertTypeFactory> */
    use HasFactory;

    protected $table = 'alert_types';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'lead_days' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function targetRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'target_role_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class, 'alert_type_id');
    }

    public function notificationTemplates(): HasMany
    {
        return $this->hasMany(NotificationTemplate::class, 'alert_type_id');
    }

    public function indicators(): HasMany
    {
        return $this->hasMany(Indicator::class, 'alert_type_id');
    }
}
