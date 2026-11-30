<?php

namespace App\Models;

use App\Casts\AsRole;
use App\Enums\Role;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
            'role' => AsRole::class,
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
            } elseif ($user->role === Role::Admin) {
                // is_admin was switched off → no longer an admin.
                $user->role = Role::Patient;
            } elseif (! $user->exists && $user->role === null) {
                $user->role = Role::Patient;
            }
            // An existing account with an unknown role is left as is; login refuses it.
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

    /** Premium periods of this patient (full history, newest last). */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** Bookings made by this patient. */
    public function counselingBookings(): HasMany
    {
        return $this->hasMany(CounselingBooking::class);
    }

    /** Bookings assigned to this psychologist. */
    public function doctorBookings(): HasMany
    {
        return $this->hasMany(CounselingBooking::class, 'doctor_id');
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(DoctorEarning::class, 'doctor_id');
    }

    /** Services this psychologist is assigned to. */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'doctor_service', 'user_id', 'service_id');
    }

    public function membershipRequests(): HasMany
    {
        return $this->hasMany(MembershipRequest::class);
    }

    /** Reviews this patient wrote. */
    public function reviews(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'user_id');
    }

    /** Reviews written about this psychologist. */
    public function receivedReviews(): HasMany
    {
        return $this->hasMany(Testimonial::class, 'doctor_id');
    }

    /**
     * Psychologists a patient may review: active, role "doctor" and approved
     * by an admin (the same rule that lets them sign in).
     */
    public function scopeReviewableDoctors(Builder $query): Builder
    {
        return $query->where('role', Role::Doctor->value)
            ->where('is_active', true)
            ->whereHas('doctorProfile', fn (Builder $q) => $q->where('verification_status', VerificationStatus::Approved->value));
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

    /**
     * Why this account may not sign in / stay signed in, or null when allowed.
     * The role always comes from the database (is_admin first, then role) —
     * never from anything the browser sends.
     */
    public function accessDenialReason(): ?string
    {
        if (! $this->is_active) {
            return 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin GROWTHEDUH.';
        }
        if ($this->isAdmin() || $this->isPatient()) {
            return null;
        }
        if ($this->isDoctor()) {
            return match ($this->doctorProfile?->verification_status) {
                VerificationStatus::Approved => null,
                VerificationStatus::Rejected => 'Akun psikolog Anda belum disetujui admin GROWTHEDUH. Silakan hubungi admin untuk informasi lebih lanjut.',
                default => 'Akun psikolog Anda masih menunggu verifikasi admin GROWTHEDUH. Anda dapat masuk setelah akun diverifikasi.',
            };
        }

        return 'Akun ini belum memiliki peran yang valid. Silakan hubungi admin GROWTHEDUH.';
    }

    /** Where this account lands after logging in (decided by its database role). */
    public function dashboardUrl(): string
    {
        return match (true) {
            $this->isAdmin() => url('/admin'),
            $this->isDoctor() => route('doctor.dashboard'),
            $this->isPatient() => route('patient.dashboard'),
            default => route('home'),
        };
    }

    /** Only active accounts flagged as admin may open the /admin panel. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->is_active !== false;
    }
}
