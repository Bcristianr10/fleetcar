<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_loans', function (Blueprint $table): void {
            $table->string('return_condition', 10)->nullable();
            $table->string('return_notes', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('asset_loans', fn (Blueprint $table) => $table->dropColumn(['return_condition', 'return_notes']));
    }
};
