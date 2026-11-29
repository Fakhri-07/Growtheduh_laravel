<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-role accounts: admin, doctor (psychologist) and patient.
 *
 * Additive only — no existing column or row is removed. `is_admin` keeps
 * controlling access to the Filament panel; existing admins get role "admin".
 * Profiles hold contact/professional data only: NO health, diagnosis,
 * booking or counselling-record fields.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('patient')->after('is_admin')->index();
            $table->boolean('is_active')->default(true)->after('role');
        });

        DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);

        Schema::create('patient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->date('birth_date')->nullable();
            $table->string('city', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Optional link to the public profile shown on /tim.
            $table->foreignId('team_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20)->nullable();
            $table->string('specialization', 160)->nullable();
            $table->string('license_number', 100)->nullable(); // STR / SIP
            $table->string('photo_path')->nullable();
            $table->enum('verification_status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_profiles');
        Schema::dropIfExists('patient_profiles');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
