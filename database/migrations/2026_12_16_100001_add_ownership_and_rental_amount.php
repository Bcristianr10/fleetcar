<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', fn (Blueprint $table) => $table->string('ownership', 10)->default('INTERNAL')->index());
        Schema::table('loan_types', fn (Blueprint $table) => $table->boolean('is_rental')->default(false));
        Schema::table('asset_loans', fn (Blueprint $table) => $table->decimal('rental_amount', 14, 2)->nullable());

        DB::table('loan_types')->where('name', 'Alquiler')->update(['is_rental' => true]);
    }

    public function down(): void
    {
        Schema::table('asset_loans', fn (Blueprint $table) => $table->dropColumn('rental_amount'));
        Schema::table('loan_types', fn (Blueprint $table) => $table->dropColumn('is_rental'));
        Schema::table('vehicles', function (Blueprint $table): void {
            $table->dropIndex(['ownership']);
            $table->dropColumn('ownership');
        });
    }
};
