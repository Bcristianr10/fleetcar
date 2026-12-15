<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_loans', fn (Blueprint $table) => $table->decimal('damage_amount', 14, 2)->nullable());
    }

    public function down(): void
    {
        Schema::table('asset_loans', fn (Blueprint $table) => $table->dropColumn('damage_amount'));
    }
};
