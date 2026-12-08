<?php

namespace App\Filament\Resources\NotificationTemplates;

use App\Enums\ChannelEnum;
use App\Filament\Resources\NotificationTemplates\Pages\ManageNotificationTemplates;
use App\Models\NotificationTemplate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class NotificationTemplateResource extends Resource
{
    protected static ?string $model = NotificationTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function getModelLabel(): string
    {
        return __('Notification template');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Notification templates');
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
            ->columns(1)
            ->components([
                TextInput::make('subject')->label(__('Subject'))->required()->maxLength(150),
                Textarea::make('body')->label(__('Message'))->required()->rows(4)->maxLength(2000)
                    ->helperText(__('The alert detail is added below this text.')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('channel', ChannelEnum::Email))
            ->columns([
                TextColumn::make('alertType.name')->label(__('Alert type'))->formatStateUsing(fn (string $state): string => __($state))->wrap(),
                TextColumn::make('channel')->label(__('Channel'))->formatStateUsing(fn (ChannelEnum $state): string => $state->label()),
                TextColumn::make('subject')->label(__('Subject'))->wrap()->visibleFrom('md'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageNotificationTemplates::route('/')];
    }
}
