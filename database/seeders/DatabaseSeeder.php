<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ContentSeeder::class);

        // Optional first admin from .env (ADMIN_EMAIL / ADMIN_PASSWORD).
        // Remove ADMIN_PASSWORD from .env after the first deploy.
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        if ($email && $password && ! User::query()->where('email', $email)->exists()) {
            User::query()->create([
                'name' => 'Admin GROWTHEDUH',
                'email' => $email,
                'password' => $password,
                'is_admin' => true,
            ]);
            $this->command?->info("Admin account created for {$email}.");
        }
    }
}
