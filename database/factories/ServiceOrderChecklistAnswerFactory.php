<?php

namespace Database\Factories;

use App\Enums\ChecklistResultEnum;
use App\Models\ChecklistTemplateItem;
use App\Models\ServiceOrderChecklist;
use App\Models\ServiceOrderChecklistAnswer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceOrderChecklistAnswer>
 */
class ServiceOrderChecklistAnswerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_order_checklist_id' => ServiceOrderChecklist::factory(),
            'item_id' => fn (array $attributes) => ChecklistTemplateItem::factory()->create([
                'template_id' => ServiceOrderChecklist::find($attributes['service_order_checklist_id'])->template_id,
            ]),
            'result' => fake()->randomElement(ChecklistResultEnum::cases()),
            'note' => null,
        ];
    }
}
