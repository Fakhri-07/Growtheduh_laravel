<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends the session and sends the user to the unified login with a reason. */
class SignOut
{
    public static function withMessage(Request $request, ?string $message): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['email' => $message ?? 'Sesi Anda telah berakhir. Silakan masuk kembali.']);
    }
}
