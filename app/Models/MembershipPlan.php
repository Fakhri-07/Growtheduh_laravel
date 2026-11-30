<?php

namespace App\Models;

use App\Models\Concerns\LogsAdminChanges;
use App\Support\Money;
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
    use LogsAdminChanges;

    public function auditedFields(): array
    {
        return ['name', 'price', 'price_includes_tax', 'tax_rate', 'duration_days', 'is_active'];
    }

    protected $fillable = ['name', 'slug', 'description', 'price', 'price_includes_tax', 'tax_rate', 'duration_days', 'membership_level', 'promo_text', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'price_includes_tax' => 'boolean', 'tax_rate' => 'decimal:2', 'duration_days' => 'integer', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    /** A plan can be bought online (simulated) only when active and priced. */
    public function isPurchasable(): bool
    {
        return $this->is_active && $this->price !== null && (float) $this->price > 0;
    }

    /**
     * Server-side price/tax breakdown. When the price includes PPN, the tax is
     * extracted from it (never added on top): base = price / (1 + rate).
     *
     * @return array{base: float, tax: float, total: float, rate: float, included: bool}
     */
    public function priceBreakdown(): array
    {
        return self::taxBreakdown((float) $this->price, (float) $this->tax_rate, (bool) $this->price_includes_tax);
    }

    public static function taxBreakdown(float $price, float $rate, bool $included): array
    {
        $rate = max(0.0, $rate);
        if ($included) {
            $base = round($price / (1 + $rate / 100), 2);

            return ['base' => $base, 'tax' => round($price - $base, 2), 'total' => round($price, 2), 'rate' => $rate, 'included' => true];
        }
        $tax = round($price * $rate / 100, 2);

        return ['base' => round($price, 2), 'tax' => $tax, 'total' => round($price + $tax, 2), 'rate' => $rate, 'included' => false];
    }

    /** e.g. "Rp367.000 — Sudah termasuk PPN 11%". */
    public function priceWithTaxLabel(): string
    {
        if ($this->price === null) {
            return 'Hubungi admin';
        }
        $b = $this->priceBreakdown();
        $rate = rtrim(rtrim(number_format($b['rate'], 2, ',', '.'), '0'), ',');

        return self::formatPrice($b['total']).($b['included'] ? " — Sudah termasuk PPN {$rate}%" : " — termasuk PPN {$rate}%");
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
        return $price === null ? 'Hubungi admin' : Money::format($price);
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
            'price_includes_tax' => (bool) $this->price_includes_tax,
            'tax_rate' => (string) $this->tax_rate,
            'duration_days' => $this->duration_days,
            'membership_level' => $this->membership_level,
            'benefits' => $this->activeBenefits()->map(fn (MembershipBenefit $b) => [
                'name' => $b->name, 'type' => $b->benefit_type->value, 'summary' => $b->summary(),
            ])->values()->all(),
        ];
    }
}
