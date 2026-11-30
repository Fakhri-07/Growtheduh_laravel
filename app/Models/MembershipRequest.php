<?php

namespace App\Models;

use App\Enums\Membership\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A patient's request to become (or stay) Premium. Only an administrator
 * can approve or reject it; approval is a membership grant, not a payment.
 * Nothing here is mass assignable — MembershipService sets every field.
 */
class MembershipRequest extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'plan_snapshot' => 'array',
            'requested_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function planName(): string
    {
        return $this->plan_snapshot['name'] ?? $this->plan?->name ?? '—';
    }
}
