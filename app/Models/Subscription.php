<?php

namespace App\Models;

use App\Enums\Membership\ActivationType;
use App\Enums\Membership\SubscriptionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Premium period for a patient. Records are never overwritten: a renewal
 * is a new row starting when the previous one ends. `amount` is the plan
 * price at grant time (snapshot), not a payment.
 */
class Subscription extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'activation_type' => ActivationType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'amount' => 'decimal:2',
            'plan_snapshot' => 'array',
            'reminders_sent' => 'array',
            'expired_notified_at' => 'datetime',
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

    public function request(): BelongsTo
    {
        return $this->belongsTo(MembershipRequest::class, 'membership_request_id');
    }

    public function activatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'activated_by');
    }

    /** Grants Premium right now: status active AND inside its date window. */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now());
    }

    /** Active and not yet ended (includes renewals that start in the future). */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('status', SubscriptionStatus::Active->value)->where('ends_at', '>', now());
    }

    public function isCurrent(): bool
    {
        return $this->status === SubscriptionStatus::Active && $this->starts_at->lte(now()) && $this->ends_at->gt(now());
    }

    /** Status as patients should see it (an unprocessed past end date reads as ended). */
    public function effectiveStatus(): SubscriptionStatus
    {
        return $this->status === SubscriptionStatus::Active && $this->ends_at->lte(now()) ? SubscriptionStatus::Expired : $this->status;
    }

    public function planName(): string
    {
        return $this->plan_snapshot['name'] ?? $this->plan?->name ?? '—';
    }
}
