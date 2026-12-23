<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Los repuestos sugeridos se amarran al tipo de trabajo; el paquete solo agrupa tipos de trabajo. */
    public function up(): void
    {
        Schema::create('item_job_type', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('job_type_id')->constrained('job_types')->cascadeOnUpdate()->cascadeOnDelete();
            $table->primary(['item_id', 'job_type_id']);
        });

        // Lo que sugería cada paquete pasa a sugerirlo cada uno de sus tipos de trabajo.
        DB::table('item_service_package as parts')
            ->join('job_type_service_package as jobs', 'jobs.service_package_id', '=', 'parts.service_package_id')
            ->select('parts.item_id', 'jobs.job_type_id')->distinct()->get()
            ->each(fn (object $row) => DB::table('item_job_type')->insertOrIgnore(['item_id' => $row->item_id, 'job_type_id' => $row->job_type_id]));

        Schema::dropIfExists('item_service_package');
    }

    public function down(): void
    {
        Schema::create('item_service_package', function (Blueprint $table) {
            $table->foreignId('service_package_id')->constrained('service_packages')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnUpdate()->cascadeOnDelete();
            $table->primary(['service_package_id', 'item_id']);
        });

        Schema::dropIfExists('item_job_type');
    }
};
