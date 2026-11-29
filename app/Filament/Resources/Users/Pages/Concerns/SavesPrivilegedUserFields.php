<?php

namespace App\Filament\Resources\Users\Pages\Concerns;

use App\Enums\Role;
use App\Enums\VerificationStatus;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Support\Arr;

/**
 * role / is_active are not mass assignable on User and verification is not
 * mass assignable on DoctorProfile, so the admin pages set them explicitly.
 */
trait SavesPrivilegedUserFields
{
    protected function fillUser(User $user, array $data): User
    {
        $user->fill(Arr::only($data, ['name', 'email', 'password']));

        // Never let an admin change their own role or status (even via a crafted request).
        if (! UserResource::isSelf($user->exists ? $user : null)) {
            $privileged = Arr::only($data, ['role', 'is_active']);
            if (isset($privileged['role'])) {
                $privileged['role'] = Role::from(UserResource::roleValue($privileged['role']));
            }
            $user->forceFill($privileged);
        }

        $user->save();

        return $user;
    }

    /** Runs after relationships are saved (afterCreate / afterSave). */
    protected function syncDoctorVerification(): void
    {
        /** @var User $user */
        $user = $this->record->refresh();
        if (! $user->isDoctor()) {
            return;
        }

        $profile = $user->doctorProfile()->firstOrCreate();
        $status = VerificationStatus::tryFrom((string) ($this->data['doctor_verification'] ?? ''));

        match ($status) {
            VerificationStatus::Approved => $profile->isApproved() ? null : $profile->approve(),
            VerificationStatus::Rejected => $profile->reject(),
            VerificationStatus::Pending => $profile->forceFill(['verification_status' => VerificationStatus::Pending, 'verified_at' => null])->save(),
            default => null,
        };
    }
}
