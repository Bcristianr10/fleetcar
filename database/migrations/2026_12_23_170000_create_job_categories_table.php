<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->boolean('active')->default(true);
        });

        Schema::table('job_types', fn (Blueprint $table) => $table->foreignId('job_category_id')->nullable()->constrained('job_categories')->cascadeOnUpdate()->restrictOnDelete());

        // Los trabajos existentes quedan en una categoría general hasta que se reclasifiquen.
        $general = DB::table('job_categories')->insertGetId(['name' => 'General', 'active' => true]);
        DB::table('job_types')->whereNull('job_category_id')->update(['job_category_id' => $general]);

        Schema::table('job_types', fn (Blueprint $table) => $table->foreignId('job_category_id')->nullable(false)->change());
    }

    public function down(): void
    {
        Schema::table('job_types', fn (Blueprint $table) => $table->dropConstrainedForeignId('job_category_id'));
        Schema::dropIfExists('job_categories');
    }
};
