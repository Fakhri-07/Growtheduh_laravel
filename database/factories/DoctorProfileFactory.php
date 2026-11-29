<?php

namespace Database\Factories;

use App\Models\DoctorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DoctorProfile>
 */
class DoctorProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => '08'.fake()->numerify('##########'),
            'specialization' => fake()->randomElement(['Psikologi Klinis', 'Psikologi Pendidikan', 'Psikologi Industri dan Organisasi']),
            'license_number' => null,
        ];
    }
}
