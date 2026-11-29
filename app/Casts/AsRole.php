<?php

namespace App\Casts;

use App\Enums\Role;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Like an enum cast, but an unknown value stored in the database reads as
 * null ("no valid role") instead of throwing — so login can refuse the
 * account cleanly. Writing an unknown value is still rejected.
 *
 * @implements CastsAttributes<Role|null, Role|string|null>
 */
class AsRole implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Role
    {
        return $value === null ? null : Role::tryFrom((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value instanceof Role) {
            return $value?->value;
        }

        return Role::tryFrom((string) $value)?->value
            ?? throw new InvalidArgumentException("Invalid role [{$value}].");
    }
}
