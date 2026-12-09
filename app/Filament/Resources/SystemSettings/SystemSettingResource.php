<?php

namespace App\Filament\Resources\SystemSettings;

use App\Filament\Resources\SystemSettings\Pages\ManageSystemSettings;
use App\Models\SystemSetting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SystemSettingResource extends Resource
{
    protected static ?string $model = SystemSetting::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    public static function getModelLabel(): string
    {
        return __('System setting');
    }

    public static function getPluralModelLabel(): string
    {
        return __('System settings');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('Maintenance');
    }

    /** Solo el administrador cambia o consulta esta información. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    private static function title(string $key): string
    {
        return match ($key) {
            'max_daily_km' => __('Maximum km per day'),
            'warranty_warning_km' => __('Warranty warning (km before the limit)'),
            'notification_retries' => __('Notification retries'),
            'gps_max_accuracy_m' => __('Maximum GPS accuracy (meters)'),
            'checklist_required' => __('Checklists required'),
            'min_evidence_photos' => __('Minimum photos at the end of the work'),
            'expense_approval_amount' => __('Expenses require approval from this amount'),
            'currency_symbol' => __('Currency'),
            default => $key,
        };
    }

    /**
     * Símbolos ofrecidos para la moneda del sistema.
     *
     * @return array<string, string>
     */
    private static function currencies(): array
    {
        return [
            '$' => '$ · '.__('Dollar / Peso'),
            '€' => '€ · '.__('Euro'),
            '£' => '£ · '.__('Pound'),
            '¥' => '¥ · '.__('Yen / Yuan'),
            'S/' => 'S/ · '.__('Sol'),
            'Q' => 'Q · '.__('Quetzal'),
            'L' => 'L · '.__('Lempira'),
            'Bs' => 'Bs · '.__('Bolivar / Boliviano'),
            'R$' => 'R$ · '.__('Real'),
            'CHF' => 'CHF · '.__('Swiss franc'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')->label(__('Setting'))->formatStateUsing(fn (string $state): string => self::title($state))->wrap(),
                TextColumn::make('value')->label(__('Value'))
                    ->formatStateUsing(fn (string $state, SystemSetting $record): string => $record->key === 'checklist_required' ? ($state === '1' ? __('Yes') : __('No')) : $state),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading(fn (SystemSetting $record): string => self::title($record->key))
                    ->schema(fn (SystemSetting $record): array => [
                        match ($record->key) {
                            'checklist_required' => Select::make('value')->label(__('Value'))->options(['1' => __('Yes'), '0' => __('No')])->required(),
                            'currency_symbol' => Select::make('value')->label(__('Currency'))->options(self::currencies())->searchable()->required(),
                            default => TextInput::make('value')->label(__('Value'))->numeric()->minValue(0)->required(),
                        },
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSystemSettings::route('/')];
    }
}
