<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    /** Los valores vacíos están pendientes de definición; no se sobrescriben los ya configurados. */
    public function run(): void
    {
        $settings = [
            'max_daily_km' => ['', 'Maximum kilometers per day accepted in an odometer reading'],
            'notification_retries' => ['3', 'Delivery attempts before a notification is marked as failed'],
            'gps_max_accuracy_m' => ['', 'Maximum GPS accuracy to consider a location valid'],
            'checklist_required' => ['1', 'Require check-in and check-out checklists'],
            'min_evidence_photos' => ['', 'Minimum photos per service order (before and after)'],
        ];

        foreach ($settings as $key => [$value, $description]) {
            SystemSetting::firstOrCreate(['key' => $key], ['value' => $value, 'description' => $description]);
        }
    }
}
