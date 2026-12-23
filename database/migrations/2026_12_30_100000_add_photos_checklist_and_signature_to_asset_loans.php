<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Salida y retorno con fotos, lista de condiciones editable, firma de quien recibe y hora de salida. */
    public function up(): void
    {
        Schema::create('loan_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->boolean('active')->default(true);
        });

        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dateTime('out_at')->nullable();
            $table->string('receiving_company', 150)->nullable();
            $table->string('departure_signature_url', 500)->nullable();
            $table->string('departure_signature_disk', 40)->nullable();
            $table->string('damage_notes', 500)->nullable();
            // Los préstamos anteriores no exigen fotos al devolverse.
            $table->boolean('photos_required')->default(false);
        });

        DB::table('asset_loans')->update(['out_at' => DB::raw('out_on')]);

        Schema::create('asset_loan_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_loan_id')->constrained('asset_loans')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('stage', 10);
            $table->string('file_url', 500);
            $table->string('disk', 40);
            $table->string('original_name', 200)->nullable();
            $table->index(['asset_loan_id', 'stage']);
        });

        Schema::create('asset_loan_checklist_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_loan_id')->constrained('asset_loans')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('loan_checklist_item_id')->constrained('loan_checklist_items')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('condition', 10);
            $table->string('notes', 300)->nullable();
            $table->unique(['asset_loan_id', 'loan_checklist_item_id']);
        });

        DB::table('loan_checklist_items')->insertOrIgnore(array_map(fn (string $name): array => ['name' => $name, 'active' => true], ['Defensas', 'Luces', 'Llantas', 'Loderas', 'Espejos', 'Enganche o quinta rueda']));
        DB::table('loan_types')->insertOrIgnore(['name' => 'Préstamo operativo', 'active' => true, 'is_rental' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_loan_checklist_answers');
        Schema::dropIfExists('asset_loan_photos');

        Schema::table('asset_loans', function (Blueprint $table) {
            $table->dropColumn(['out_at', 'receiving_company', 'departure_signature_url', 'departure_signature_disk', 'damage_notes', 'photos_required']);
        });

        Schema::dropIfExists('loan_checklist_items');
    }
};
