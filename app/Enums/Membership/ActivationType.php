<?php

namespace App\Enums\Membership;

/**
 * How a Premium period was granted. In this phase every type is an
 * administrator decision — none of them means a payment was received.
 * A future payment integration adds its own case (e.g. "payment").
 */
enum ActivationType: string
{
    case AdminGrant = 'admin_grant';
    case PromotionalGrant = 'promotional_grant';
    case ComplimentaryGrant = 'complimentary_grant';

    public function label(): string
    {
        return match ($this) {
            self::AdminGrant => 'Diberikan admin',
            self::PromotionalGrant => 'Promosi',
            self::ComplimentaryGrant => 'Komplimen',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
