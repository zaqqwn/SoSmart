<?php

namespace App\Http\Middleware;

use App\Services\BrowserPushSubscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps a signed-in session honest.
 *
 * LoginController checks account_status once, at the door. That is not enough:
 * a session can outlive the check. If an administrator suspends a student who
 * is already logged in, that student keeps browsing until they choose to log
 * out. This middleware re-reads the status on every request, so a suspension
 * takes effect on the suspended user's very next click.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only ever reached behind the `auth` middleware, so a null user means
        // the route group was wired up wrongly. Fail closed rather than crash.
        if ($user === null) {
            return redirect()->route('login');
        }

        // --- SUSPENDED WHILE SIGNED IN ---
        if ($user->isSuspended()) {
            return $this->eject($request, 'Your account has been suspended. Please contact the administrator.');
        }

        // --- NEVER FINISHED VERIFYING ---
        // Registration cannot normally produce this: the account is only
        // usable after the OTP. It can still happen if an administrator
        // resets a status, so it is handled rather than assumed away.
        if (! $user->isVerified()) {
            return $this->eject($request, 'Please verify your email address before continuing.');
        }

        return $next($request);
    }

    // --- END THE SESSION AND SEND THEM BACK TO THE LOGIN PAGE ---
    private function eject(Request $request, string $reason): Response
    {
        BrowserPushSubscription::detach($request);
        Auth::logout();

        // The same three steps as logging out by hand. invalidate() throws the
        // session data away; regenerateToken() issues a fresh CSRF token, so
        // the login form they land on is not carrying the dead one.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $reason]);
    }
}
