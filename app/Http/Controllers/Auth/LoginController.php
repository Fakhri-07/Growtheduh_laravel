<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login for the public website. /login (patients) and /dokter/login
 * (psychologists) share this logic; the role stored on the account — never
 * the page used — decides which dashboard the user lands on.
 */
class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function create(): View
    {
        return view('auth.login', ['portal' => 'patient']);
    }

    public function createDoctor(): View
    {
        return view('auth.login', ['portal' => 'doctor']);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $this->ensureIsNotRateLimited($request, $throttleKey);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        RateLimiter::clear($throttleKey);

        /** @var User $user */
        $user = Auth::user();
        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages(['email' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin GROWTHEDUH.']);
        }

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
