<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Enums\RolesEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Role'))
                    ->formatStateUsing(fn (string $state): string => RolesEnum::tryFrom($state)?->label() ?? $state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label(__('Permissions'))
                    ->counts('permissions')
                    ->badge(),
                TextColumn::make('users_count')
                    ->label(__('Users'))
                    ->counts('users')
                    ->visibleFrom('md'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => $record->users()->exists()),
            ]);
    }
}
