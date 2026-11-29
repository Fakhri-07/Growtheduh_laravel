<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard: `role:patient`, `role:doctor` (comma-separate for several).
 * Must run after `auth`. Deactivated accounts are logged out immediately,
 * even mid-session; any other role gets 403.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user->is_active) {
            $login = $user->isDoctor() ? 'doctor.login' : 'login';
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route($login)
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin GROWTHEDUH.']);
        }

        $allowed = array_map(fn (string $r) => Role::from($r), $roles);
        abort_unless(in_array($user->role, $allowed, true), 403, 'Halaman ini tidak tersedia untuk jenis akun Anda.');

        return $next($request);
    }
}
