<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\User;
use App\Services\EmailOtp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * UC02 Verify Account: the email OTP step that UC01 Register Account
 * includes («include» on the use-case diagram).
 *
 * The address being verified is held in the session rather than in the URL.
 * A query string would let anyone request a code for somebody else's address,
 * and would put it in browser history and server logs.
 */
class VerifyOtpController extends Controller
{
    public const SESSION_KEY = 'pending_verification_email';

    public function __construct(private readonly EmailOtp $otp) {}

    public function show(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if ($email === null) {
            return redirect()->route('register');
        }

        return view('auth.verify', [
            'email'   => $email,
            'expired' => ! $this->otp->hasActiveCode($email),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if ($email === null) {
            return redirect()->route('register');
        }

        $request->validate([
            'code' => ['required', 'digits:'.EmailOtp::LENGTH],
        ]);

        if (! $this->otp->check($email, $request->string('code')->toString())) {
            $remaining = $this->otp->attemptsRemaining($email);

            throw ValidationException::withMessages([
                'code' => $remaining > 0
                    ? "That code is not correct. {$remaining} attempt(s) left."
                    : 'Too many incorrect attempts. Request a new code.',
            ]);
        }

        $user = User::where('userEmail', $email)->firstOrFail();

        // Guarded against mass assignment, so both are set explicitly.
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $request->session()->forget(self::SESSION_KEY);

        // Deliberately NOT logged in here. Verification proves the person
        // controls the mailbox; logging in is a separate act that proves they
        // know the password. Keeping them apart also means a verified user
        // never lands on the site in a half-signed-in state.
        return redirect()->route('login')
            ->with('status', 'Account verified. You may log in.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get(self::SESSION_KEY);

        if ($email === null) {
            return redirect()->route('register');
        }

        $user = User::where('userEmail', $email)->firstOrFail();

        self::sendCode($this->otp, $user);

        return back()->with('status', 'A new code is on its way.');
    }

    /**
     * Issue a code and mail it. Shared with registration so both paths use
     * exactly the same logic.
     */
    public static function sendCode(EmailOtp $otp, User $user): void
    {
        $code = $otp->issue($user->userEmail);

        Mail::to($user->userEmail)->send(new OtpMail($code, $user->userName));
    }
}
