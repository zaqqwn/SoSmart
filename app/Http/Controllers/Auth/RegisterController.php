<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailOtp;
use App\Services\Stall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * UC01 Register Account, which always finishes with the email OTP check
 * in VerifyOtpController.
 */
class RegisterController extends Controller
{
    public function __construct(private readonly EmailOtp $otp) {}

    // --- SHOW THE REGISTRATION FORM ---
    public function create(): View
    {
        // No stall here (1 December 2026), only "n items from n sellers".
        return view('auth.register', Stall::counts());
    }

    // --- CREATE THE ACCOUNT ---
    public function store(Request $request): RedirectResponse
    {
        // The student types only their matric number. Their UiTM address is
        // always <matric>@student.uitm.edu.my (19 December 2026), so asking for
        // both was redundant. Any userEmail posted with the form is ignored.
        //
        // These rules are repeated in public/js/register-validation.js for live
        // feedback. THIS copy is the one that matters - JavaScript can be
        // switched off, or the request posted straight to this endpoint.
        $validated = $request->validate(
            [
                // No digits. The punctuation allowed covers real Malaysian
                // names: Nur'ain, Siti-Aishah, Md. Faiz, Muthu a/l Samy.
                'userName' => ['required', 'string', 'max:255', 'regex:/^[\pL\pM\s.\'\/-]+$/u'],

                // Exactly ten digits, kept as a string so leading zeros stay.
                'matricNo' => ['required', 'digits:10', 'unique:students,matricNo'],

                // "confirmed" looks for a matching userPass_confirmation field.
                'userPass' => ['required', 'confirmed', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],

                // What the student wants to do. A student is always a buyer, a
                // seller or both - never neither.
                'roleChoice' => ['required', 'in:buy,sell,both'],
            ],
            [
                'userName.regex'      => 'A name cannot contain numbers.',
                'matricNo.digits'     => 'A matric number is exactly 10 digits.',
                'matricNo.unique'     => 'That matric number is already registered.',
                'userPass.min'        => 'Your password must be at least 8 characters.',
                'userPass.regex'      => 'Your password must contain both letters and numbers.',
                'roleChoice.required' => 'Choose whether you want to buy, sell or both.',
                'roleChoice.in'       => 'Choose whether you want to buy, sell or both.',
            ]
        );

        $email = self::emailForMatric($validated['matricNo']);

        // A unique matric normally means a unique address. This guards the one
        // case where it does not: an older account that already owns the address.
        if (User::where('userEmail', $email)->exists()) {
            throw ValidationException::withMessages([
                'matricNo' => 'That matric number is already registered.',
            ]);
        }

        // --- WRITE THE ROWS TOGETHER ---
        // A transaction, so a failure part way through cannot leave a user with
        // no student record.
        $user = DB::transaction(function () use ($validated, $email) {
            // Only name, email and password can be mass assigned. role and
            // accountStatus are guarded, so they fall back to their database
            // defaults of 'student' and 'unverified' - a registrant can never
            // arrive already verified, or as an administrator.
            $user = User::create([
                'userName'  => $validated['userName'],
                'userEmail' => $email,
                'userPass'  => $validated['userPass'],
            ]);

            $student = $user->student()->create([
                'matricNo' => $validated['matricNo'],
            ]);

            if (in_array($validated['roleChoice'], ['buy', 'both'], true)) {
                $student->buyer()->create([]);
            }

            // The sellers row starts without a DuitNow QR. After Telegram is
            // linked, the Set up selling step asks for it; until then the
            // student cannot publish an item.
            if (in_array($validated['roleChoice'], ['sell', 'both'], true)) {
                $student->seller()->create([]);
            }

            return $user;
        });

        // --- HAND OVER TO VERIFICATION ---
        // Held in the session rather than flashed, so reloading the verify page
        // does not lose track of who is being verified.
        $request->session()->put(VerifyOtpController::SESSION_KEY, $user->userEmail);

        VerifyOtpController::sendCode($this->otp, $user);

        return redirect()->route('verify.show');
    }

    /** A UiTM student's address is their matric number at the student domain. */
    public static function emailForMatric(string $matricNo): string
    {
        return strtolower(trim($matricNo)).'@student.uitm.edu.my';
    }
}
