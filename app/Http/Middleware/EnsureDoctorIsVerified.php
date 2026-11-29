<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Doctor dashboard guard (after `role:doctor`): checked server-side on every
 * request, so revoking approval takes effect immediately.
 */
class EnsureDoctorIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->isVerifiedDoctor()) {
            return redirect()->route('doctor.pending');
        }

        return $next($request);
    }
}
