<?php

namespace App\Enums\Membership;

/** A patient's current membership level — derived, never stored on the user. */
enum MembershipLevel: string
{
    case Free = 'free';
    case Premium = 'premium';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free Member',
            self::Premium => 'Premium Member',
        };
    }
}
