<?php

namespace Database\Factories;

use App\Enums\RolesEnum;
use App\Models\AlertType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<AlertType>
 */
class AlertTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('???-#####'),
            'name' => fake()->words(3, true),
            'target_role_id' => fn () => Role::findOrCreate(RolesEnum::Admin->value)->id,
            'lead_days' => fake()->numberBetween(1, 30),
            'active' => true,
        ];
    }
}
