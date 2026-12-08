<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Enums\ActivityActionEnum;
use App\Filament\Resources\ActivityLogs\Pages\ManageActivityLogs;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ActivityLogResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getModelLabel(): string
    {
        return __('Activity');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Activity log');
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

    public static function infolist(Schema $schema): Schema
    {
        $json = fn (string $name, string $label): TextEntry => TextEntry::make($name)->label($label)
            ->state(fn (ActivityLog $record): string => $record->{$name} === null ? '—' : json_encode($record->{$name}, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))
            ->extraAttributes(['class' => 'whitespace-pre-wrap break-all font-mono text-xs'])
            ->columnSpanFull();

        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                TextEntry::make('user.name')->label(__('User'))->placeholder('—'),
                TextEntry::make('date')->label(__('Date'))->dateTime('d/m/Y H:i', 'America/Bogota'),
                TextEntry::make('ip')->label('IP')->placeholder('—'),
                TextEntry::make('device')->label(__('Device'))->placeholder('—'),
                $json('old_value', __('Before')),
                $json('new_value', __('After')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('date')->label(__('Date'))->dateTime('d/m/Y H:i', 'America/Bogota')->sortable(),
                TextColumn::make('user.name')->label(__('User'))->placeholder('—')->searchable()->visibleFrom('md'),
                TextColumn::make('action')->label(__('Action'))->badge()->formatStateUsing(fn (ActivityActionEnum $state): string => $state->label()),
                TextColumn::make('entity')->label(__('Record'))->formatStateUsing(fn (string $state, ActivityLog $record): string => "{$state} #{$record->entity_id}")->searchable(),
            ])
            ->filters([
                SelectFilter::make('action')->label(__('Action'))
                    ->options(collect(ActivityActionEnum::cases())->mapWithKeys(fn (ActivityActionEnum $action): array => [$action->value => $action->label()])),
                SelectFilter::make('entity')->label(__('Record'))
                    ->options(fn (): array => ActivityLog::distinct()->orderBy('entity')->pluck('entity', 'entity')->all()),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageActivityLogs::route('/')];
    }
}
