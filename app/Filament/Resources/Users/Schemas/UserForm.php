<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\RolesEnum;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => Str::lower($state))
                    ->helperText(fn (Get $get): ?string => $get('is_internal')
                        ? __('Internal users must use their Microsoft 365 account email.')
                        : null),
                Toggle::make('is_internal')
                    ->label(__('Internal user (Microsoft 365)'))
                    ->live(),
                Toggle::make('active')
                    ->label(__('Active'))
                    ->default(true)
                    ->disabled(fn (?User $record): bool => (bool) $record?->is(auth()->user())),
                TextInput::make('password')
                    ->label(__('Password'))
                    ->password()
                    ->revealable()
                    ->minLength(8)
                    ->required(fn (string $operation, Get $get): bool => $operation === 'create' && ! $get('is_internal'))
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Select::make('roles')
                    ->label(__('Role'))
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $record): string => RolesEnum::tryFrom($record->name)?->label() ?? $record->name)
                    ->multiple()
                    ->preload()
                    ->required()
                    // Solo un administrador asigna roles, y no puede quitarse el suyo.
                    ->visible(fn (): bool => auth()->user()->isAdmin())
                    ->disabled(fn (?User $record): bool => (bool) $record?->is(auth()->user())),
            ]);
    }
}
