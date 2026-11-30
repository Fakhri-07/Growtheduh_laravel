<?php

namespace App\Enums\Membership;

/**
 * Stored status of a subscription record. Whether a patient is Premium RIGHT
 * NOW is always decided from status + starts_at/ends_at (see
 * MembershipService), so an "active" row past its end date grants nothing
 * even before the hourly expiry job marks it "expired".
 */
enum SubscriptionStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Expired => 'Berakhir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Expired => 'gray',
            self::Cancelled => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
