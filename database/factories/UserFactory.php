<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Models\DoctorProfile;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role' => Role::Admin, 'is_admin' => true, 'is_active' => true]);
    }

    public function patient(): static
    {
        return $this->state(fn () => ['role' => Role::Patient, 'is_admin' => false])
            ->has(PatientProfile::factory());
    }

    /** A psychologist; approved unless a status is given. */
    public function doctor(VerificationStatus $status = VerificationStatus::Approved): static
    {
        return $this->state(fn () => ['role' => Role::Doctor, 'is_admin' => false])
            ->afterCreating(function (User $user) use ($status) {
                $profile = DoctorProfile::factory()->for($user)->create();
                $profile->forceFill([
                    'verification_status' => $status,
                    'verified_at' => $status === VerificationStatus::Approved ? now() : null,
                ])->save();
            });
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
