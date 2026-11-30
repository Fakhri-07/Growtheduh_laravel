<?php

namespace App\Enums\Payments;

/** What a transaction buys. Membership and counseling revenue are always reported separately. */
enum TransactionType: string
{
    case Membership = 'membership';
    case Counseling = 'counseling';

    public function label(): string
    {
        return match ($this) {
            self::Membership => 'Membership Premium',
            self::Counseling => 'Sesi konseling',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
