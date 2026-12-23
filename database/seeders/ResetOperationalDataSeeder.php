<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deja la base solo con los vehículos, sus datos relacionados (empresas, talleres, tipos de motor, planes de
 * mantenimiento, tipos de trabajo) y los usuarios con su configuración. Borra todo lo operativo: órdenes, lecturas,
 * inventario, compras, préstamos, alertas, bitácoras y los archivos subidos. Solo corre fuera de producción.
 */
class ResetOperationalDataSeeder extends Seeder
{
    /** Orden de borrado: primero lo que depende de otras tablas. */
    private const array TABLES = [
        'notification_messages', 'alerts', 'part_alerts',
        'asset_loan_checklist_answers', 'asset_loan_notes', 'asset_loan_photos', 'asset_loans',
        'material_return_lines', 'material_returns', 'material_issue_lines', 'material_issues',
        'stock_transfer_lines', 'stock_transfers', 'stocks', 'batches',
        'goods_receipt_attachments', 'goods_receipts', 'purchase_order_lines', 'purchase_orders',
        'service_order_checklist_answers', 'service_order_checklists', 'service_order_customer_parts', 'service_order_evidences',
        'service_order_external_expenses', 'service_order_labors', 'service_order_location_events', 'service_order_mechanics',
        'service_order_reviews', 'service_order_signatures', 'service_order_task_sessions', 'service_order_voids', 'pauses',
        'service_orders', 'warranty_approvals', 'service_requests', 'odometer_readings', 'overtime_requests',
        'external_service_files', 'external_services', 'offline_operations', 'historical_part_usages',
        'item_service_package', 'job_type_service_package', 'service_packages', 'item_supplier', 'items', 'item_categories', 'suppliers',
        'indicator_values', 'activity_logs', 'audit_logs', 'scan_codes', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks',
    ];

    private const array UPLOAD_FOLDERS = ['service-orders', 'odometer', 'receipts', 'asset-loans', 'external-services'];

    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'No se puede reiniciar la base en producción.');

        Schema::disableForeignKeyConstraints();

        foreach (self::TABLES as $table) {
            Schema::hasTable($table) && DB::table($table)->delete();
        }

        DB::table('sqlite_sequence')->whereIn('name', self::TABLES)->delete();
        Schema::enableForeignKeyConstraints();

        // Los equipos conservan su lectura, pero sin el historial que la sustentaba.
        foreach (self::UPLOAD_FOLDERS as $folder) {
            Storage::disk(config('filesystems.uploads_disk'))->deleteDirectory($folder);
        }
    }
}
