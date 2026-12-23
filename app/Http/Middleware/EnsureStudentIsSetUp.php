<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a student who has not finished setting up to the step they missed
 * (19 December 2026). Runs after `active`, on every marketplace route.
 *
 *   1. Telegram linked - required, because the SoSmart bot is how a student
 *      hears about orders and requests.
 *   2. A usable role - a student who chose Sell only must add their DuitNow
 *      QR before they are a seller (or switch to buying instead). Checked
 *      on every visit, so a sign-up abandoned at that step resumes there.
 *
 * Administrators are not students and always pass.
 */
class EnsureStudentIsSetUp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->isAdmin()) {
            return $next($request);
        }

        if (config('services.telegram.required') && $user->telegramChatID === null) {
            return redirect()->route('setup.telegram');
        }

        if ($user->student !== null && ! $user->student->hasActiveRole()) {
            return redirect()->route('setup.selling');
        }

        return $next($request);
    }
}
