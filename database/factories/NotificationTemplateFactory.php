<?php

namespace Database\Factories;

use App\Enums\ChannelEnum;
use App\Models\AlertType;
use App\Models\NotificationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationTemplate>
 */
class NotificationTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'alert_type_id' => AlertType::factory(),
            'channel' => fake()->randomElement(ChannelEnum::cases()),
            'subject' => fake()->sentence(),
            'body' => fake()->paragraph(),
        ];
    }
}
