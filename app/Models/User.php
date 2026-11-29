<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * One account table for every role.
 *
 * `role`, `is_admin` and `is_active` are deliberately NOT mass assignable:
 * public forms can never grant themselves privileges. Trusted code (admin
 * panel, artisan commands, seeders) sets them with forceFill().
 *
 * `is_admin` remains the switch for the Filament panel (backward compatible)
 * and is kept in sync with `role` automatically on save.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Mirrors the column default so new, unsaved models are active too. */
    protected $attributes = ['is_active' => true];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
            'role' => Role::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('role') && $user->role !== null) {
                // Role changed explicitly → derive the panel flag from it.
                $user->is_admin = $user->role === Role::Admin;
            } elseif ($user->is_admin) {
                // Legacy code paths that only set is_admin (admin:create, old seeds).
                $user->role = Role::Admin;
            } elseif ($user->role === null || $user->role === Role::Admin) {
                $user->role = Role::Patient;
            }
        });
    }

    public function patientProfile(): HasOne
    {
        return $this->hasOne(PatientProfile::class);
    }

    public function doctorProfile(): HasOne
    {
        return $this->hasOne(DoctorProfile::class);
    }

    public function hasRole(Role $role): bool
    {
        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function isDoctor(): bool
    {
        return $this->role === Role::Doctor;
    }

    public function isPatient(): bool
    {
        return $this->role === Role::Patient;
    }

    /** A doctor may use the doctor dashboard only when active and approved by an admin. */
    public function isVerifiedDoctor(): bool
    {
        return $this->isDoctor()
            && $this->is_active
            && $this->doctorProfile?->verification_status === VerificationStatus::Approved;
    }

    /** Where this account lands after logging in. */
    public function dashboardUrl(): string
    {
        return match (true) {
            $this->isAdmin() => url('/admin'),
            $this->isDoctor() => route('doctor.dashboard'),
            default => route('patient.dashboard'),
        };
    }

    /** Only active accounts flagged as admin may open the /admin panel. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->is_active !== false;
    }
}
