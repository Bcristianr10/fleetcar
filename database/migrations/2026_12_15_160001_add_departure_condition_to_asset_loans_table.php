<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_loans', function (Blueprint $table): void {
            $table->string('departure_condition', 10)->nullable();
            $table->string('departure_notes', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('asset_loans', fn (Blueprint $table) => $table->dropColumn(['departure_condition', 'departure_notes']));
    }
};
