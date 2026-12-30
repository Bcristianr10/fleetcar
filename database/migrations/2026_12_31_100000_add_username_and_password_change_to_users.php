<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique();
            $table->boolean('must_change_password')->default(false);
        });

        // Los usuarios existentes parten con la parte del correo antes de la arroba.
        $taken = [];

        DB::table('users')->orderBy('id')->get(['id', 'email'])->each(function (object $user) use (&$taken): void {
            $base = Str::of(Str::before($user->email, '@'))->lower()->replaceMatches('/[^a-z0-9._-]/', '')->limit(30, '')->value() ?: 'user';
            $name = $base;

            for ($i = 2; in_array($name, $taken, true); $i++) {
                $name = $base.$i;
            }

            $taken[] = $name;
            DB::table('users')->where('id', $user->id)->update(['username' => $name]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'must_change_password']);
        });
    }
};
