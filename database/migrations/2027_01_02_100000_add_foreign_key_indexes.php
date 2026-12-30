<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** SQLite no indexa las llaves foráneas: se agregan las que usan las búsquedas frecuentes. */
    private const array INDEXES = [
        'batches' => ['purchase_order_line_id'],
        'material_issue_lines' => ['material_issue_id', 'batch_id'],
        'service_order_labors' => ['service_order_id'],
        'service_requests' => ['mechanic_id'],
        'purchase_order_lines' => ['item_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }
    }
};
