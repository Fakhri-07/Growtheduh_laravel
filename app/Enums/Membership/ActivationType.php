<?php

namespace App\Enums\Membership;

/**
 * How a Premium period was granted. "purchase" = bought by the patient
 * (in this phase through a SIMULATED payment); the grant types are
 * administrator decisions and are never purchases.
 */
enum ActivationType: string
{
    case Purchase = 'purchase';
    case AdminGrant = 'admin_grant';
    case PromotionalGrant = 'promotional_grant';
    case ComplimentaryGrant = 'complimentary_grant';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Pembelian (simulasi)',
            self::AdminGrant => 'Diberikan admin',
            self::PromotionalGrant => 'Promosi',
            self::ComplimentaryGrant => 'Komplimen',
        };
    }

    public function isGrant(): bool
    {
        return $this !== self::Purchase;
    }

    /** All types (filters). */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }

    /** Types an admin may choose when granting manually. */
    public static function grantOptions(): array
    {
        return collect(self::cases())->filter(fn (self $s) => $s->isGrant())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
