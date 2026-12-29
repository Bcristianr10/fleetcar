<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /** Valores iniciales: no se sobrescriben los ya configurados. */
    public function run(): void
    {
        $settings = [
            'max_daily_km' => ['1200', 'Maximum kilometers per day accepted in an odometer reading'],
            'notification_retries' => ['3', 'Delivery attempts before a notification is marked as failed'],
            'gps_max_accuracy_m' => ['50', 'Maximum GPS accuracy to consider a location valid'],
            'checklist_required' => ['1', 'Require check-in and check-out checklists'],
            'min_evidence_photos' => ['2', 'Minimum photos at the end of a service order'],
            'warranty_warning_km' => ['1000', 'Kilometers before the end of a warranty to raise the alert'],
            'expense_approval_amount' => ['0', 'External expenses from this amount require approval (0: all of them)'],
            'parts_margin_percent' => ['0', 'Profit percentage added to parts billed to external equipment'],
            'currency_symbol' => ['$', 'Currency symbol shown next to every money value'],
            'signature_required' => ['0', 'Require the delivery signature to close a service order'],
            'maintenance_warn_hours' => ['30', 'Hours before the service limit to raise the early warning'],
            'maintenance_warn_km' => ['1000', 'Kilometers before the service limit to raise the early warning'],
            'maintenance_warn_days' => ['7', 'Days before the service date to raise the early warning'],
            'maintenance_by_usage' => ['1', 'Also schedule maintenance by kilometers or hours of use (off: by days only)'],
        ];

        foreach ($settings as $key => [$value, $description]) {
            SystemSetting::firstOrCreate(['key' => $key], ['value' => $value, 'description' => $description]);
        }
    }
}
