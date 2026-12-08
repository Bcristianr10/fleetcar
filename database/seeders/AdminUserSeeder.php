<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $user = User::updateOrCreate(
            ['email' => 'billi.ruiz@ptymgmt.com'],
            ['name' => 'Billi Ruiz', 'active' => true, 'is_internal' => true, 'locale' => 'es'],
        );

        $user->syncRoles(array_column(RolesEnum::cases(), 'value'));
        $user->workshops()->sync(Workshop::pluck('id'));
    }
}
