<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Una recepción puede traer varias facturas o comprobantes: pasan de una columna a una tabla. */
    public function up(): void
    {
        Schema::create('goods_receipt_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained('goods_receipts')->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('file_url', 500);
            $table->string('disk', 40);
            $table->string('original_name', 200)->nullable();
        });

        DB::table('goods_receipts')->whereNotNull('file_url')->get(['id', 'file_url', 'disk'])->each(fn (object $receipt) => DB::table('goods_receipt_attachments')->insert([
            'goods_receipt_id' => $receipt->id, 'file_url' => $receipt->file_url, 'disk' => $receipt->disk ?? config('filesystems.uploads_disk'),
        ]));

        Schema::table('goods_receipts', fn (Blueprint $table) => $table->dropColumn(['file_url', 'disk']));
    }

    public function down(): void
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->string('file_url', 500)->nullable();
            $table->string('disk', 40)->nullable();
        });

        Schema::dropIfExists('goods_receipt_attachments');
    }
};
