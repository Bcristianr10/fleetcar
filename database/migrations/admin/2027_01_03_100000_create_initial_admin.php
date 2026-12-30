<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Administrador inicial con contraseña temporal. `php artisan migrate` no lee esta subcarpeta; solo corre con:
 * php artisan migrate --path=database/migrations/admin --force
 * La contraseña se muestra una sola vez en la consola y se debe cambiar en el primer ingreso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);

        $user = User::where('email', 'billi.ruiz@ptymgmt.com')->firstOrFail();
        $password = Str::password(16, symbols: false);

        $user->forceFill(['password' => $password, 'must_change_password' => true, 'active' => true])->save();

        echo PHP_EOL."  Usuario: {$user->username} (o {$user->email})".PHP_EOL."  Contraseña temporal: {$password}".PHP_EOL.PHP_EOL;
    }

    /** El usuario creado no se borra. */
    public function down(): void {}
};
