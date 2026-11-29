<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A review. Written by a signed-in patient (user_id) about a verified
 * psychologist (doctor_id); older reviews may have neither (anonymous).
 * Public pages only ever show "approved" reviews; the patient sees all of
 * their own reviews, whatever the status, in /pasien/ulasan.
 */
class Testimonial extends Model
{
    /**
     * Admins edit content and moderation fields via the panel. The author and
     * psychologist are never mass assignable: ReviewController sets them from
     * the signed-in user and a validated psychologist id.
     */
    protected $guarded = ['id', 'user_id', 'doctor_id'];

    public const STATUS_LABELS = ['pending' => 'Menunggu tinjauan', 'approved' => 'Dipublikasikan', 'rejected' => 'Tidak dipublikasikan'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'claims_client' => 'boolean',
            'consent_publication' => 'boolean',
            'is_verified' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    /** The patient who wrote the review. */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** The psychologist the review is about. */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')->orderByDesc('created_at');
    }

    /** Reviews about the psychologist account(s) linked to a public team profile. */
    public function scopeForTeamMember(Builder $query, TeamMember $member): Builder
    {
        return $query->whereHas('doctor.doctorProfile', fn (Builder $q) => $q->where('team_member_id', $member->id));
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Average rating and distribution of approved reviews. */
    public static function stats(): array
    {
        $ratings = static::query()->where('status', 'approved')->pluck('rating');
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($ratings as $r) {
            if (isset($distribution[$r])) {
                $distribution[$r]++;
            }
        }
        $count = $ratings->count();

        return [
            'count' => $count,
            'average' => $count ? round($ratings->avg(), 1) : 0,
            'distribution' => $distribution,
        ];
    }
}
