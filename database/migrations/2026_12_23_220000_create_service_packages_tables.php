<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->boolean('active')->default(true);
        });

        Schema::create('job_type_service_package', function (Blueprint $table) {
            $table->foreignId('service_package_id')->constrained('service_packages')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('job_type_id')->constrained('job_types')->cascadeOnUpdate()->restrictOnDelete();
            $table->primary(['service_package_id', 'job_type_id']);
        });

        Schema::create('item_service_package', function (Blueprint $table) {
            $table->foreignId('service_package_id')->constrained('service_packages')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->restrictOnDelete();
            $table->primary(['service_package_id', 'item_id']);
        });

        Schema::table('service_orders', fn (Blueprint $table) => $table->foreignId('service_package_id')->nullable()->constrained('service_packages')->cascadeOnUpdate()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('service_orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('service_package_id'));
        Schema::dropIfExists('item_service_package');
        Schema::dropIfExists('job_type_service_package');
        Schema::dropIfExists('service_packages');
    }
};
