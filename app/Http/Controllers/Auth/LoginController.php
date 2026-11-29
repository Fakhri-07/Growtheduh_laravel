<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The single login for patients, psychologists and admins (/login).
 *
 * The form only carries email + password. After the password is checked,
 * the account's role is read from the database (is_admin, then role) and
 * the account is allowed in only when active — and, for psychologists,
 * verified. The session is created on the "web" guard, the same guard the
 * Filament panel uses, so admins land in /admin already signed in.
 */
class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $this->ensureIsNotRateLimited($request, $throttleKey);

        $provider = Auth::guard('web')->getProvider();
        /** @var User|null $user */
        $user = $provider->retrieveByCredentials(['email' => $credentials['email']]);

        if (! $user || ! $provider->validateCredentials($user, $credentials)) {
            RateLimiter::hit($throttleKey, 60);
            event(new Failed('web', $user, $credentials));

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($throttleKey);
        $provider->rehashPasswordIfRequired($user, $credentials);

        // Role & status checks happen BEFORE a session exists.
        if ($reason = $user->accessDenialReason()) {
            throw ValidationException::withMessages(['email' => $reason]);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->to($this->intendedFor($request, $user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda telah keluar dari akun.');
    }

    /** Honour the "intended" URL only when it belongs to this user's own area. */
    private function intendedFor(Request $request, User $user): string
    {
        $intended = (string) $request->session()->pull('url.intended', '');
        $area = match (true) {
            $user->isAdmin() => '/admin',
            $user->isDoctor() => '/dokter',
            default => '/pasien',
        };
        $path = '/'.ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        $sameHost = parse_url($intended, PHP_URL_HOST) === $request->getHost();

        return $intended && $sameHost && str_starts_with($path, $area) ? $intended : $user->dashboardUrl();
    }

    private function ensureIsNotRateLimited(Request $request, string $key): void
    {
        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));
        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'email' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }
}
