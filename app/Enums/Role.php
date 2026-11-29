<?php

namespace App\Enums;

/** Account roles. Stored in users.role; admins also keep users.is_admin = true. */
enum Role: string
{
    case Admin = 'admin';
    case Doctor = 'doctor';
    case Patient = 'patient';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Doctor => 'Psikolog',
            self::Patient => 'Pasien',
        };
    }

    /** @return array<string, string> value => label, for select fields. */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $r) => $r->value, self::cases()),
            array_map(fn (self $r) => $r->label(), self::cases()),
        );
    }
}
