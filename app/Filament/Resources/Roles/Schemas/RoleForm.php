<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Enums\PermissionsEnum;
use App\Enums\RolesEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (?Role $record): bool => (bool) RolesEnum::tryFrom($record?->name ?? '')),
                CheckboxList::make('permissions')
                    ->label(__('Permissions'))
                    ->relationship('permissions', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Permission $record): string => PermissionsEnum::tryFrom($record->name)?->label() ?? $record->name)
                    // syncPermissions limpia la caché de Spatie; el sync directo no.
                    ->saveRelationshipsUsing(fn (Role $record, ?array $state) => $record->syncPermissions(Permission::findMany($state ?? [])))
                    ->disabled(fn (?Role $record): bool => $record?->name === RolesEnum::Admin->value)
                    ->helperText(fn (?Role $record): ?string => $record?->name === RolesEnum::Admin->value
                        ? __('The administrator role always keeps all permissions.')
                        : null)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->bulkToggleable()
                    ->columnSpanFull(),
            ]);
    }
}
