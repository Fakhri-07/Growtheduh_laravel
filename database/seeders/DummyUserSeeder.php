<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\RevenueSharingRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Test accounts for every role — LOCAL DEVELOPMENT / TESTING ONLY.
 *
 *   php artisan db:seed --class=DummyUserSeeder
 *
 * Idempotent: re-running updates these three emails only and never touches
 * other accounts. Refuses to run in production.
 */
class DummyUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DummyUserSeeder tidak dijalankan di production.');

            return;
        }

        DB::transaction(function () {
            $this->account('admin@growtheduh.test', 'System Administrator', 'Admin123!', Role::Admin);

            $doctor = $this->account('doctor@growtheduh.test', 'Dr. Andi Pratama', 'Doctor123!', Role::Doctor);
            $profile = $doctor->doctorProfile()->updateOrCreate([], ['specialization' => 'Clinical Psychology']);
            if (! $profile->isApproved()) {
                $profile->approve();
            }

            $patient = $this->account('patient@growtheduh.test', 'Budi Santoso', 'Patient123!', Role::Patient);
            $patient->patientProfile()->updateOrCreate([], ['phone' => '081234567890']);

            // Example global revenue split for local testing only — set the real one in Admin → Aturan bagi hasil.
            RevenueSharingRule::query()->firstOrCreate(['name' => 'Contoh global (development)'], [
                'doctor_percentage' => 70, 'platform_percentage' => 30, 'is_active' => true,
                'notes' => 'Contoh untuk pengujian lokal. Ganti dengan persentase yang disepakati.',
            ]);
        });

        $this->command?->info('Akun uji dibuat: admin@growtheduh.test, doctor@growtheduh.test, patient@growtheduh.test (khusus lokal).');
    }

    private function account(string $email, string $name, string $password, Role $role): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $name,
            'password' => $password, // hashed by the "hashed" cast
            'role' => $role,
            'is_admin' => $role === Role::Admin,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return $user;
    }
}
