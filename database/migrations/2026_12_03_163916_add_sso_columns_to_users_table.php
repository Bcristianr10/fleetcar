<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->default(true);
            $table->boolean('is_internal')->default(false);
            $table->string('azure_id', 191)->nullable()->unique();
            $table->string('sso_provider', 50)->nullable();
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['azure_id']);
            $table->dropColumn(['active', 'is_internal', 'azure_id', 'sso_provider']);
            $table->string('password')->nullable(false)->change();
        });
    }
};
