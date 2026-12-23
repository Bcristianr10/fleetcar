<?php

namespace App\Models;

use Database\Factories\ServicePackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Plantilla de servicio (p. ej. "Mantenimiento preventivo mula"): agrupa los tipos de trabajo que se precargan; los repuestos sugeridos vienen de cada tipo de trabajo. */
#[Fillable(['name', 'active'])]
class ServicePackage extends Model
{
    /** @use HasFactory<ServicePackageFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function jobTypes(): BelongsToMany
    {
        return $this->belongsToMany(JobType::class, 'job_type_service_package');
    }

    public function serviceOrders(): HasMany
    {
        return $this->hasMany(ServiceOrder::class, 'service_package_id');
    }
}
