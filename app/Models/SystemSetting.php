<?php

namespace App\Models;

use App\Actions\MaintenanceSchedule;
use Database\Factories\SystemSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value', 'description'])]
class SystemSetting extends Model
{
    /** @use HasFactory<SystemSettingFactory> */
    use HasFactory;

    protected $table = 'system_settings';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    private static ?string $currency = null;

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            self::$currency = null;
            $setting->key === 'maintenance_by_usage' && app(MaintenanceSchedule::class)->refreshAll();
        });
    }

    /** Símbolo de moneda configurado en la configuración global. */
    public static function currencySymbol(): string
    {
        return self::$currency ??= (string) (static::find('currency_symbol')?->value ?: '$');
    }

    /** Monto con el símbolo de moneda del sistema. */
    public static function money(string|int|float|null $amount, int $decimals = 2): string
    {
        return $amount === null ? '—' : self::currencySymbol().' '.number_format((float) $amount, $decimals);
    }
}
