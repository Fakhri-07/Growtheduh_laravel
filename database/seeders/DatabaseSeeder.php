<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);
        $this->call(MembershipPlanSeeder::class);
        $this->call(CounselingSeeder::class);

        // Optional first admin from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
        // Remove ADMIN_PASSWORD from .env after the first deploy.
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password && ! User::query()->where('email', $email)->exists()) {
            User::query()->make([
                'name' => 'Admin GROWTHEDUH',
                'email' => $email,
                'password' => $password,
            ])->forceFill(['role' => Role::Admin, 'is_admin' => true, 'is_active' => true])->save();
            $this->command?->info("Admin account created for {$email}.");
        }

        // Test accounts for every role — local development only, never production.
        if (app()->environment('local')) {
            $this->call(DummyUserSeeder::class);
        }
    }
}
