<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Student;
use App\Services\EmailOtp;
use App\Services\Stall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Log in. Not a use case on the diagram: being logged in is the
 * precondition of every use case except UC01 Register Account.
 */
class LoginController extends Controller
{
    public function __construct(private readonly EmailOtp $otp) {}

    public function create(): View
    {
        // No stall here (1 December 2026), only "n items from n sellers".
        return view('auth.login', Stall::counts());
    }

    public function store(Request $request): RedirectResponse
    {
        // ID only (19 December 2026): a student types their matric number and
        // an administrator their staff ID. The email is never typed.
        $request->merge(['loginID' => trim((string) $request->input('loginID'))]);

        $credentials = $request->validate([
            'loginID'  => ['required', 'string', 'max:50'],
            'userPass' => ['required', 'string'],
        ], [
            'loginID.required' => 'Enter your student ID or staff ID.',
        ]);

        $email = $this->emailForLoginId($credentials['loginID']);

        // No "remember me": sessions end when the browser session does. On
        // shared campus machines a long-lived cookie is a liability, and the
        // marketplace holds a payment trail worth protecting.
        // The password column is userPass, but Auth::attempt() always takes the
        // typed password under the key 'password' and hashes-compares it itself.
        if ($email === null || ! Auth::attempt(['userEmail' => $email, 'password' => $credentials['userPass']])) {
            // One message for an unknown ID and a wrong password. Saying which
            // was wrong would confirm to a stranger whether an account exists
            // (account enumeration).
            throw ValidationException::withMessages([
                'loginID' => 'Those details do not match our records.',
            ]);
        }

        $user = Auth::user();

        // Authentication succeeded, but the account may not be usable yet.
        if ($user->isSuspended()) {
            $this->forceLogout($request);

            throw ValidationException::withMessages([
                'loginID' => 'This account is suspended. Contact the administrator.',
            ]);
        }

        if (! $user->isVerified()) {
            $this->forceLogout($request);

            // Send them on to finish registration's OTP step rather than
            // leaving them stuck.
            $request->session()->put(VerifyOtpController::SESSION_KEY, $user->userEmail);
            VerifyOtpController::sendCode($this->otp, $user);

            return redirect()->route('verify.show')
                ->with('status', 'Your address is not verified yet. We have sent you a new code.');
        }

        // Defeats session fixation: any session id an attacker planted before
        // login stops being valid the moment the user authenticates.
        $request->session()->regenerate();

        // Students enter the marketplace; administrators enter their own
        // protected workspace. The two roles are disjoint in the database.
        if ($user->isAdmin()) {
            // Do not honour an old intended student URL for an administrator.
            // Role separation is more important than returning to /browse.
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('browse'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function forceLogout(Request $request): void
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * The account address behind a typed ID, or null when nothing matches.
     * Ten digits is a matric number (students); anything else is a staff ID
     * (administrators). Each is looked up only in its own table.
     */
    private function emailForLoginId(string $loginId): ?string
    {
        $user = preg_match('/^\d{10}$/', $loginId) === 1
            ? Student::where('matricNo', $loginId)->first()?->user
            : Admin::where('staffID', $loginId)->first()?->user;

        return $user?->userEmail;
    }
}
