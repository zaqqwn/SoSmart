<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailOtp;
use App\Services\Stall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        // One canonical form for the address, so Aina@Student.UiTM.edu.my and
        // aina@student.uitm.edu.my cannot become two accounts.
        $request->merge([
            'userEmail' => strtolower(trim((string) $request->input('userEmail'))),
        ]);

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

                'userEmail' => [
                    'required', 'string', 'email', 'max:255',
                    'ends_with:@student.uitm.edu.my',
                    'unique:users,userEmail',
                ],

                // "confirmed" looks for a matching userPass_confirmation field.
                'userPass' => ['required', 'confirmed', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/'],
            ],
            [
                'userName.regex'    => 'A name cannot contain numbers.',
                'matricNo.digits'  => 'A matric number is exactly 10 digits.',
                'matricNo.unique'  => 'That matric number is already registered.',
                'userEmail.ends_with' => 'Registration is open to UiTM students only. Use your @student.uitm.edu.my address.',
                'userEmail.unique'  => 'An account already exists for that address.',
                'userPass.min'      => 'Your password must be at least 8 characters.',
                'userPass.regex'    => 'Your password must contain both letters and numbers.',
            ]
        );

        // --- WRITE THE THREE ROWS TOGETHER ---
        // A transaction, so a failure part way through cannot leave a user with
        // no student record.
        $user = DB::transaction(function () use ($validated) {
            // Only name, email and password can be mass assigned. role and
            // accountStatus are guarded, so they fall back to their database
            // defaults of 'student' and 'unverified' - a registrant can never
            // arrive already verified, or as an administrator.
            $user = User::create([
                'userName'  => $validated['userName'],
                'userEmail' => $validated['userEmail'],
                'userPass'  => $validated['userPass'],
            ]);

            $student = $user->student()->create([
                'matricNo' => $validated['matricNo'],
            ]);

            // Every student can order from day one. The seller role is created
            // later, when they publish their first item.
            $student->buyer()->create([]);

            return $user;
        });

        // --- HAND OVER TO VERIFICATION ---
        // Held in the session rather than flashed, so reloading the verify page
        // does not lose track of who is being verified.
        $request->session()->put(VerifyOtpController::SESSION_KEY, $user->userEmail);

        VerifyOtpController::sendCode($this->otp, $user);

        return redirect()->route('verify.show');
    }
}
