<?php

namespace App\Filament\Resources\Users\Pages;

use App\Enums\RolesEnum;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        if ($this->record->roles()->doesntExist()) {
            $this->record->assignRole(RolesEnum::User->value);
        }
    }
}
