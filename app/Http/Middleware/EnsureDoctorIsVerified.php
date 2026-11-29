<?php

namespace App\Http\Middleware;

use App\Support\SignOut;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Doctor dashboard guard (after `role:doctor`): checked server-side on every
 * request, so an admin revoking approval signs the psychologist out at once.
 */
class EnsureDoctorIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        // Always read the current verification from the database.
        $user = $request->user()->load('doctorProfile');

        if (! $user->isVerifiedDoctor()) {
            return SignOut::withMessage($request, $user->accessDenialReason());
        }

        return $next($request);
    }
}
