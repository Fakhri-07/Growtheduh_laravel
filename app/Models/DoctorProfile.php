<?php

namespace App\Models;

use App\Enums\VerificationStatus;
use App\Models\Concerns\CleansUpUploads;
use App\Support\Media;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Professional details of a psychologist account.
 *
 * `verification_status` / `verified_at` are not mass assignable: only an
 * admin changes them, through approve() / reject().
 */
class DoctorProfile extends Model
{
    /** @use HasFactory<DoctorProfileFactory> */
    use CleansUpUploads, HasFactory;

    /** Image columns stored on the "uploads" disk. */
    protected array $uploadColumns = ['photo_path'];

    protected $fillable = ['phone', 'specialization', 'license_number', 'photo_path', 'team_member_id'];

    protected $attributes = ['verification_status' => 'pending'];

    protected function casts(): array
    {
        return [
            'verification_status' => VerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teamMember(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class);
    }

    public function photoUrl(): ?string
    {
        return Media::url($this->photo_path) ?? $this->teamMember?->portraitUrl();
    }

    public function isApproved(): bool
    {
        return $this->verification_status === VerificationStatus::Approved;
    }

    public function approve(): void
    {
        $this->forceFill(['verification_status' => VerificationStatus::Approved, 'verified_at' => now()])->save();
    }

    public function reject(): void
    {
        $this->forceFill(['verification_status' => VerificationStatus::Rejected, 'verified_at' => null])->save();
    }
}
