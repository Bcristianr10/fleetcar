<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('registered_by_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('borrower_name', 150);
            $table->string('borrower_document', 30)->nullable();
            $table->string('borrower_phone', 30)->nullable();
            $table->date('out_on');
            $table->date('expected_return_on');
            $table->date('returned_on')->nullable();
            $table->string('location', 300);
            $table->index(['returned_on', 'expected_return_on']);
        });

        Schema::create('asset_loan_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_loan_id')->constrained('asset_loans')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('note', 500);
            $table->string('location', 300)->nullable();
            $table->dateTime('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_loan_notes');
        Schema::dropIfExists('asset_loans');
    }
};
