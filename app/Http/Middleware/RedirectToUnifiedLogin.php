<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate;

/**
 * Filament's auth middleware, but guests opening /admin are sent to the
 * unified /login page (the session there uses the same "web" guard).
 * Filament's own /admin/login page remains reachable as a fallback.
 */
class RedirectToUnifiedLogin extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return route('login');
    }
}
