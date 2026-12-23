<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * El inventario se vuelve a generar con capas FIFO y unidades convertidas: se borra lo anterior.
     * Antes de quitar las salidas de material, su costo se resta de cada orden para que el total siga cuadrando.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('material_issues')->get()->each(function (object $issue): void {
                $cost = DB::table('material_issue_lines')->where('material_issue_id', $issue->id)->get()
                    ->reduce(fn (string $total, object $line): string => bcadd($total, bcmul((string) $line->quantity, (string) $line->unit_cost, 5), 5), '0');
                $order = DB::table('service_orders')->find($issue->service_order_id);

                if ($order !== null) {
                    DB::table('service_orders')->where('id', $order->id)->update(['total_cost' => max(0, (float) bcsub((string) $order->total_cost, $cost, 2))]);
                }
            });

            $alerts = DB::table('part_alerts')->pluck('alert_id');

            DB::table('material_return_lines')->delete();
            DB::table('material_returns')->delete();
            DB::table('part_alerts')->delete();
            DB::table('notification_messages')->whereIn('alert_id', $alerts)->delete();
            DB::table('alerts')->whereIn('id', $alerts)->delete();
            DB::table('material_issue_lines')->delete();
            DB::table('material_issues')->delete();
            DB::table('stock_transfer_lines')->delete();
            DB::table('stock_transfers')->delete();
            DB::table('stocks')->delete();
            DB::table('batches')->delete();
            DB::table('goods_receipts')->delete();
            DB::table('purchase_order_lines')->delete();
            DB::table('purchase_orders')->delete();
        });
    }

    /** Lo borrado no se puede recuperar desde aquí. */
    public function down(): void {}
};
