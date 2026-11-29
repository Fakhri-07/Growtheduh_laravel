<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Support\SignOut;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: `role:patient`, `role:doctor` (comma-separate for several).
 * Must run after `auth`. Accounts deactivated (or left without a valid role)
 * are signed out immediately, even mid-session; any other role gets 403.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user->is_active || ($user->role === null && ! $user->isAdmin())) {
            return SignOut::withMessage($request, $user->accessDenialReason());
        }

        $allowed = array_map(fn (string $r) => Role::from($r), $roles);
        abort_unless(in_array($user->role, $allowed, true), 403, 'Halaman ini tidak tersedia untuk jenis akun Anda.');

        return $next($request);
    }
}
