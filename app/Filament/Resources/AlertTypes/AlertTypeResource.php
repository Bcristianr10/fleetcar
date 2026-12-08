<?php

namespace App\Filament\Resources\AlertTypes;

use App\Enums\RolesEnum;
use App\Filament\Resources\AlertTypes\Pages\ManageAlertTypes;
use App\Models\AlertType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;
use UnitEnum;

class AlertTypeResource extends Resource
{
    protected static ?string $model = AlertType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    public static function getModelLabel(): string
    {
        return __('Alert type');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Alert types');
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Select::make('target_role_id')->label(__('Notify role'))->relationship('targetRole', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $record): string => RolesEnum::tryFrom($record->name)?->label() ?? $record->name)
                    ->required(),
                TextInput::make('lead_days')->label(__('Days of notice'))->integer()->minValue(0)->maxValue(365)->required(),
                Toggle::make('active')->label(__('Active')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Alert type'))->formatStateUsing(fn (string $state): string => __($state))->wrap()->searchable(),
                TextColumn::make('targetRole.name')->label(__('Notify role'))
                    ->formatStateUsing(fn (string $state): string => RolesEnum::tryFrom($state)?->label() ?? $state)->visibleFrom('md'),
                TextColumn::make('lead_days')->label(__('Days of notice'))->visibleFrom('md'),
                IconColumn::make('active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAlertTypes::route('/')];
    }
}
