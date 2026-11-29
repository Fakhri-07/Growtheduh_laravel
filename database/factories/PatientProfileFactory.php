<?php

namespace Database\Factories;

use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PatientProfile>
 */
class PatientProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => '08'.fake()->numerify('##########'),
            'birth_date' => fake()->optional()->dateTimeBetween('-60 years', '-18 years'),
            'city' => fake()->optional()->city(),
        ];
    }
}
