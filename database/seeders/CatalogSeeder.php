<?php

namespace Database\Seeders;

use App\Actions\Notifier;
use App\Enums\AlertTypeEnum;
use App\Enums\ChannelEnum;
use App\Enums\CheckStageEnum;

use App\Models\ChecklistTemplate;
use App\Models\EngineType;
use App\Models\Indicator;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\LoanType;
use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;


class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAlertTypes();
        $this->seedChecklists();
        $this->seedJobTypes();
        $this->seedEngineTypes();
        $this->seedLoanTypes();
        $this->seedIndicators();
    }

    private function seedAlertTypes(): void
    {
        foreach (AlertTypeEnum::cases() as $code) {
            $type = app(Notifier::class)->type($code);

            NotificationTemplate::firstOrCreate(
                ['alert_type_id' => $type->id, 'channel' => ChannelEnum::Email],
                ['subject' => $type->name, 'body' => $type->name],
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
        foreach ([['Lubrication', 'Oil change', 60], ['Brakes', 'Brake service', 120], ['Tires', 'Tire rotation', 45], ['General', 'General inspection', 90]] as [$category, $name, $minutes]) {
            JobType::firstOrCreate(['name' => $name], ['job_category_id' => JobCategory::firstOrCreate(['name' => $category])->id, 'flat_rate' => 0, 'estimated_duration_minutes' => $minutes]);
        }
    }

    private function seedEngineTypes(): void
    {
        foreach (['International', 'Freelander'] as $name) {
            EngineType::firstOrCreate(['name' => $name]);
        }
    }

    private function seedLoanTypes(): void
    {
        foreach (['Préstamo temporal', 'Alquiler', 'Traslado entre empresas', 'Demostración'] as $name) {
            LoanType::firstOrCreate(['name' => $name]);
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
