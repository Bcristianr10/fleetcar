<?php

use Database\Seeders\ShowcaseSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Datos de muestra. `php artisan migrate` no lee esta subcarpeta; solo corre con:
 * php artisan migrate --path=database/migrations/demo
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('db:seed', ['--class' => ShowcaseSeeder::class, '--force' => true]);
    }

    /** Los datos creados no se borran. */
    public function down(): void {}
};
