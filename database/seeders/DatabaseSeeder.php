<?php

namespace Database\Seeders;

use App\Enums\RolesEnum;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RolesAndPermissionsSeeder::class, SystemSettingSeeder::class, CatalogSeeder::class]);

        if (! app()->isLocal()) {
            return;
        }

        User::firstOrCreate(['email' => 'admin@example.com'], ['name' => 'Admin', 'is_internal' => true])
            ->syncRoles(RolesEnum::Admin->value);

        User::firstOrCreate(['email' => 'user@example.com'], ['name' => 'User', 'password' => 'password'])
            ->syncRoles(RolesEnum::User->value);

        $this->call(DemoDataSeeder::class);
    }
}
