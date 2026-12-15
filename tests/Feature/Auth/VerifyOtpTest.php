<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\EmailOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The email OTP step of UC01 Register Account.
 */
class VerifyOtpTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'userName'                => 'Aina Sofea',
        'matricNo'             => '2021456789',
        'userEmail'                => 'aina@student.uitm.edu.my',
        'userPass'              => 'secret1234',
        'userPass_confirmation' => 'secret1234',
    ];

    /** Register, and return the code that was emailed. */
    private function registerAndCaptureCode(): string
    {
        Mail::fake();

        $this->post('/register', $this->valid);

        $code = null;

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        return $code;
    }

    public function test_the_verify_page_is_unreachable_without_a_pending_address(): void
    {
        $this->get('/verify')->assertRedirect('/register');
    }

    public function test_a_correct_code_verifies_the_account_and_sends_the_user_to_log_in(): void
    {
        $code = $this->registerAndCaptureCode();

        $this->post('/verify', ['code' => $code])
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'Account verified. You may log in.');

        $user = User::where('userEmail', 'aina@student.uitm.edu.my')->first();

        $this->assertSame('verified', $user->accountStatus);
        $this->assertNotNull($user->userVerifiedAt);

        // Verification proves control of the mailbox; logging in is a separate
        // act that proves knowledge of the password.
        $this->assertGuest();
    }

    public function test_the_verified_user_can_then_log_in(): void
    {
        $code = $this->registerAndCaptureCode();
        $this->post('/verify', ['code' => $code]);

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertRedirect('/browse');

        $this->assertAuthenticated();
    }

    public function test_a_wrong_code_is_rejected_and_the_account_stays_unverified(): void
    {
        $code = $this->registerAndCaptureCode();
        $wrong = str_pad((string) ((((int) $code) + 1) % 1000000), 6, '0', STR_PAD_LEFT);

        $this->post('/verify', ['code' => $wrong])->assertSessionHasErrors('code');

        $this->assertSame('unverified', User::first()->accountStatus);
        $this->assertGuest();
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $code = $this->registerAndCaptureCode();

        $this->post('/verify', ['code' => $code]);

        // Replay the same code with the address put back in the session.
        $this->withSession([\App\Http\Controllers\Auth\VerifyOtpController::SESSION_KEY => 'aina@student.uitm.edu.my'])
            ->post('/verify', ['code' => $code])
            ->assertSessionHasErrors('code');
    }

    public function test_too_many_wrong_guesses_destroys_the_code(): void
    {
        $code = $this->registerAndCaptureCode();
        $wrong = str_pad((string) ((((int) $code) + 1) % 1000000), 6, '0', STR_PAD_LEFT);

        for ($i = 0; $i < EmailOtp::MAX_ATTEMPTS; $i++) {
            $this->post('/verify', ['code' => $wrong]);
        }

        // Even the right code no longer works — the guesser burned it.
        $this->post('/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertSame('unverified', User::first()->accountStatus);
    }

    public function test_resending_issues_a_different_code_and_invalidates_the_old_one(): void
    {
        $first = $this->registerAndCaptureCode();

        $codes = [];

        $this->post('/verify/resend');

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$codes) {
            $codes[] = $mail->code;

            return true;
        });

        $second = end($codes);

        $this->assertNotSame($first, $second);

        $this->post('/verify', ['code' => $first])->assertSessionHasErrors('code');
        $this->post('/verify', ['code' => $second])->assertRedirect('/login');
    }

    public function test_the_code_is_not_stored_in_plain_text(): void
    {
        $code = $this->registerAndCaptureCode();

        $stored = cache()->get('otp:aina@student.uitm.edu.my');

        $this->assertNotNull($stored);
        $this->assertNotSame($code, $stored);
        $this->assertTrue(password_verify($code, $stored));
    }

    public function test_a_malformed_code_is_rejected_before_it_reaches_the_service(): void
    {
        $this->registerAndCaptureCode();

        foreach (['12345', '1234567', 'abcdef', ''] as $bad) {
            $this->post('/verify', ['code' => $bad])->assertSessionHasErrors('code');
        }
    }
}
