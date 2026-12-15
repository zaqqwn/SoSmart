<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Log in (a precondition of the use cases, not a use case on the diagram).
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $status = 'verified'): User
    {
        $user = User::create([
            'userName'     => 'Aina Sofea',
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ]);

        $user->accountStatus = $status;

        if ($status === 'verified') {
            $user->userVerifiedAt = now();
        }

        $user->save();
        $user->student()->create(['matricNo' => '2021456789'])->buyer()->create([]);

        return $user;
    }

    public function test_a_verified_student_can_log_in(): void
    {
        $user = $this->student();

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertRedirect('/browse');

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_verified_admin_is_sent_to_the_admin_workspace(): void
    {
        $admin = User::create([
            'userName' => 'Encik Rahman',
            'userEmail' => 'rahman@uitm.edu.my',
            'userPass' => 'secret1234',
        ]);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();
        $admin->admin()->create(['staffID' => 'STAFF001']);

        // Even an intended student URL must not override the admin workspace.
        $this->get('/browse')->assertRedirect('/login');

        $this->post('/login', [
            'userEmail' => 'rahman@uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_wrong_password_is_refused(): void
    {
        $this->student();

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'wrong-password',
        ])->assertSessionHasErrors('userEmail');

        $this->assertGuest();
    }

    public function test_the_error_does_not_reveal_whether_an_account_exists(): void
    {
        $this->student();

        $unknown = $this->post('/login', [
            'userEmail'    => 'nobody@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertSessionHasErrors('userEmail');

        $wrongPassword = $this->from('/login')->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'wrong-password',
        ])->assertSessionHasErrors('userEmail');

        // Identical wording, so a stranger cannot enumerate valid addresses.
        $this->assertSame(
            $unknown->getSession()->get('errors')->first('userEmail'),
            $wrongPassword->getSession()->get('errors')->first('userEmail'),
        );
    }

    public function test_an_unverified_student_is_sent_to_verification_with_a_fresh_code(): void
    {
        Mail::fake();

        $this->student('unverified');

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertRedirect('/verify');

        // Correct credentials, but the account is not usable yet.
        $this->assertGuest();
        Mail::assertSent(OtpMail::class);
    }

    public function test_a_suspended_account_cannot_log_in(): void
    {
        Mail::fake();

        $this->student('suspended');

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ])->assertSessionHasErrors('userEmail');

        $this->assertGuest();

        // A suspended account is not offered a way back in.
        Mail::assertNothingSent();
    }

    public function test_logging_in_regenerates_the_session_id(): void
    {
        $this->student();

        $this->get('/login');
        $before = session()->getId();

        $this->post('/login', [
            'userEmail'    => 'aina@student.uitm.edu.my',
            'userPass' => 'secret1234',
        ]);

        // Defeats session fixation.
        $this->assertNotSame($before, session()->getId());
    }

    public function test_a_logged_in_user_cannot_reach_the_guest_pages(): void
    {
        $this->actingAs($this->student());

        $this->get('/login')->assertRedirect();
        $this->get('/register')->assertRedirect();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->student());

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
