<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A Premium membership plan (e.g. "Premium Bulanan", 30 days), managed in
 * Admin → Membership. Not related to counseling services/packages.
 * `price` is display information only — no payment is taken in this phase.
 */
class MembershipPlan extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'price', 'duration_days', 'membership_level', 'promo_text', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'duration_days' => 'integer', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function benefits(): HasMany
    {
        return $this->hasMany(MembershipBenefit::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(MembershipRequest::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Benefits shown for this plan: its own + those for every Premium plan. */
    public function activeBenefits()
    {
        return MembershipBenefit::query()->currentlyActive()
            ->where(fn (Builder $q) => $q->whereNull('membership_plan_id')->orWhere('membership_plan_id', $this->id))
            ->orderBy('sort_order')->get();
    }

    public function priceLabel(): string
    {
        return self::formatPrice($this->price);
    }

    public static function formatPrice(mixed $price): string
    {
        return $price === null ? 'Hubungi admin' : 'Rp '.number_format((float) $price, 0, ',', '.');
    }

    public function durationLabel(): string
    {
        return match (true) {
            $this->duration_days % 365 === 0 => ($this->duration_days / 365).' tahun',
            $this->duration_days % 30 === 0 => ($this->duration_days / 30).' bulan',
            default => $this->duration_days.' hari',
        };
    }

    /** Frozen copy stored with requests and subscriptions. */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price === null ? null : (string) $this->price,
            'duration_days' => $this->duration_days,
            'membership_level' => $this->membership_level,
            'benefits' => $this->activeBenefits()->map(fn (MembershipBenefit $b) => [
                'name' => $b->name, 'type' => $b->benefit_type->value, 'summary' => $b->summary(),
            ])->values()->all(),
        ];
    }
}
