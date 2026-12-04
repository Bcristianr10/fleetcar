<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('Email'))->searchable()->sortable()->visibleFrom('md'),
                TextColumn::make('roles.name')->label(__('Role'))->badge(),
                IconColumn::make('is_internal')->label(__('Internal user (Microsoft 365)'))->boolean()->visibleFrom('lg'),
                IconColumn::make('active')->label(__('Active'))->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
