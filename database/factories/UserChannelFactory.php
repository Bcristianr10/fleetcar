<?php

namespace Database\Factories;

use App\Enums\ChannelEnum;
use App\Models\User;
use App\Models\UserChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserChannel>
 */
class UserChannelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => ChannelEnum::Email,
            'destination' => fake()->safeEmail(),
            'active' => true,
        ];
    }
}
