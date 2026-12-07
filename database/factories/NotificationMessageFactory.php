<?php

namespace Database\Factories;

use App\Enums\ChannelEnum;
use App\Enums\NotificationStatusEnum;
use App\Models\NotificationMessage;
use App\Models\NotificationTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationMessage>
 */
class NotificationMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'template_id' => NotificationTemplate::factory(),
            'alert_id' => null,
            'channel' => ChannelEnum::Email,
            'status' => NotificationStatusEnum::Pending,
            'attempts' => 0,
            'sent_at' => null,
            'read_at' => null,
        ];
    }
}
