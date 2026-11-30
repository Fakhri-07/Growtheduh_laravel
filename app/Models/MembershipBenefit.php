<?php

namespace App\Models;

use App\Enums\Membership\BenefitType;
use App\Models\Concerns\LogsAdminChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A configurable Premium benefit. `membership_plan_id` null = every Premium
 * plan. Discounts (type service_discount) are calculated on the server by
 * MembershipService::discountFor(); patients never send discount values.
 */
class MembershipBenefit extends Model
{
    use LogsAdminChanges;

    public function auditedFields(): array
    {
        return ['membership_plan_id', 'benefit_type', 'discount_type', 'benefit_value', 'max_discount', 'min_purchase', 'configuration', 'starts_at', 'ends_at', 'is_active'];
    }

    public const DISCOUNT_PERCENTAGE = 'percentage';

    public const DISCOUNT_FIXED = 'fixed';

    protected $fillable = ['membership_plan_id', 'name', 'description', 'benefit_type', 'discount_type', 'benefit_value',
        'max_discount', 'min_purchase', 'configuration', 'starts_at', 'ends_at', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'benefit_type' => BenefitType::class,
            'benefit_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'min_purchase' => 'decimal:2',
            'configuration' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /** Enabled and within its optional date window. */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function scopeForPlan(Builder $query, ?int $planId): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('membership_plan_id')->orWhere('membership_plan_id', $planId));
    }

    /** Service ids a discount applies to; empty = every service. */
    public function serviceIds(): array
    {
        return array_map('intval', $this->configuration['service_ids'] ?? []);
    }

    public function appliesToService(?int $serviceId): bool
    {
        $ids = $this->serviceIds();

        return $ids === [] || ($serviceId !== null && in_array($serviceId, $ids, true));
    }

    /** Discount this benefit gives on an amount (0 when not applicable). */
    public function discountOn(float $amount): float
    {
        if ($this->benefit_type !== BenefitType::ServiceDiscount || $amount <= 0 || $this->benefit_value === null) {
            return 0.0;
        }
        if ($this->min_purchase !== null && $amount < (float) $this->min_purchase) {
            return 0.0;
        }

        $discount = $this->discount_type === self::DISCOUNT_PERCENTAGE
            ? $amount * min(100.0, (float) $this->benefit_value) / 100
            : (float) $this->benefit_value;

        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(min($discount, $amount), 2);
    }

    /** Second line under the benefit name: discount details, else the admin's description. */
    public function detail(): ?string
    {
        if ($this->benefit_type === BenefitType::ServiceDiscount) {
            return $this->summary();
        }
        if (! $this->benefit_type->isSupported()) {
            return 'Segera hadir';
        }

        return $this->description ?: null;
    }

    /** One-line description for patients. */
    public function summary(): string
    {
        if ($this->benefit_type === BenefitType::ServiceDiscount && $this->benefit_value !== null) {
            $value = $this->discount_type === self::DISCOUNT_PERCENTAGE
                ? rtrim(rtrim(number_format((float) $this->benefit_value, 2, ',', '.'), '0'), ',').'%'
                : MembershipPlan::formatPrice($this->benefit_value);
            $text = "Diskon {$value}";
            if ($this->max_discount !== null) {
                $text .= ' (maks. '.MembershipPlan::formatPrice($this->max_discount).')';
            }
            if ($this->min_purchase !== null) {
                $text .= ', min. '.MembershipPlan::formatPrice($this->min_purchase);
            }

            return $text;
        }

        return $this->benefit_type->isSupported() ? $this->benefit_type->label() : $this->benefit_type->label().' (segera hadir)';
    }
}
