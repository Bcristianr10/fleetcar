<?php

namespace Database\Seeders;

use App\Enums\ChannelEnum;
use App\Enums\CheckStageEnum;
use App\Enums\RolesEnum;
use App\Models\AlertType;
use App\Models\ChecklistTemplate;
use App\Models\Indicator;
use App\Models\JobType;
use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAlertTypes();
        $this->seedChecklists();
        $this->seedJobTypes();
        $this->seedIndicators();
    }

    private function seedAlertTypes(): void
    {
        $types = [
            'PART_REPLACEMENT' => ['Part replacement due', 15, RolesEnum::Office],
            'BATCH_EXPIRATION' => ['Batch about to expire', 30, RolesEnum::Office],
            'WARRANTY_EXPIRATION' => ['Vehicle warranty about to expire', 30, RolesEnum::Office],
            'INDICATOR_THRESHOLD' => ['Indicator above threshold', 0, RolesEnum::Office],
            'OUTSIDE_GEOFENCE' => ['Service outside the workshop area', 0, RolesEnum::Approver],
        ];

        foreach ($types as $code => [$name, $leadDays, $role]) {
            $type = AlertType::firstOrCreate(['code' => $code], ['name' => $name, 'target_role_id' => Role::findByName($role->value)->id, 'lead_days' => $leadDays]);

            NotificationTemplate::firstOrCreate(
                ['alert_type_id' => $type->id, 'channel' => ChannelEnum::Email],
                ['subject' => $name, 'body' => $name],
            );
        }
    }

    private function seedChecklists(): void
    {
        $points = ['Body and paint condition', 'Tires', 'Lights', 'Fluid levels', 'Tools and accessories'];

        foreach (['Check-in inspection' => CheckStageEnum::CheckIn, 'Check-out inspection' => CheckStageEnum::CheckOut] as $name => $stage) {
            $template = ChecklistTemplate::firstOrCreate(['name' => $name], ['stage' => $stage]);

            foreach ($points as $index => $description) {
                $template->templateItems()->firstOrCreate(['sort_order' => $index + 1], ['description' => $description, 'required' => true]);
            }
        }
    }

    /** Tarifas en cero: las define el negocio desde el panel. */
    private function seedJobTypes(): void
    {
        foreach (['Oil change' => 60, 'Brake service' => 120, 'Tire rotation' => 45, 'General inspection' => 90] as $name => $minutes) {
            JobType::firstOrCreate(['name' => $name], ['flat_rate' => 0, 'estimated_duration_minutes' => $minutes]);
        }
    }

    private function seedIndicators(): void
    {
        $indicators = [
            'ESTIMATED_VS_ACTUAL_TIME' => ['Estimated vs actual time', '%'],
            'NET_TIME_BY_JOB_TYPE' => ['Net time by job type', 'minutes'],
            'COST_PER_VEHICLE' => ['Cost per vehicle', 'COP'],
            'COST_PER_KM' => ['Cost per kilometer', 'COP/km'],
            'REPEATED_PART_FAILURES' => ['Repeated part failures', 'count'],
            'PAUSES_BY_REASON' => ['Pauses by reason', 'count'],
            'SERVICES_OUTSIDE_AREA' => ['Services outside the workshop area', 'count'],
        ];

        foreach ($indicators as $code => [$name, $unit]) {
            Indicator::firstOrCreate(['code' => $code], ['name' => $name, 'unit' => $unit]);
        }
    }
}
