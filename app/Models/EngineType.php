<?php

namespace App\Models;

use Database\Factories\EngineTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'active'])]
class EngineType extends Model
{
    /** @use HasFactory<EngineTypeFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    /** Busca sin distinguir mayúsculas. */
    public static function findByName(string $name): ?self
    {
        return self::whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'engine_type_id');
    }
}
