<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The `active` middleware - App\Http\Middleware\EnsureAccountIsActive.
 *
 * LoginTest already proves a suspended account cannot get through the login
 * form. These tests cover the case the login form cannot see: an account whose
 * status changes while its session is already open.
 */
class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $status = 'verified'): User
    {
        $user = User::create([
            'name'     => 'Aina Sofea',
            'email'    => 'aina@student.uitm.edu.my',
            'password' => 'secret1234',
        ]);

        $user->account_status   = $status;
        $user->email_verified_at = $status === 'verified' ? now() : null;
        $user->save();

        $user->student()->create(['matric_no' => '2021456789'])->buyer()->create([]);

        return $user;
    }

    public function test_a_verified_student_reaches_the_marketplace(): void
    {
        $this->actingAs($this->student())
            ->get('/browse')
            ->assertOk()
            ->assertSee('Browse the marketplace');
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_the_login_page(): void
    {
        $this->get('/browse')->assertRedirect('/login');
    }

    public function test_a_student_suspended_mid_session_is_ejected_on_the_next_request(): void
    {
        $user = $this->student();

        // The session is opened while the account is still in good standing.
        $this->actingAs($user)->get('/browse')->assertOk();

        // An administrator suspends them. Nothing touches their session.
        $user->account_status = 'suspended';
        $user->save();

        // Their very next click ends it.
        $this->get('/browse')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_an_unverified_account_cannot_use_the_marketplace(): void
    {
        $this->actingAs($this->student('unverified'))
            ->get('/browse')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_a_suspended_student_can_still_log_themselves_out(): void
    {
        $user = $this->student();
        $this->actingAs($user);

        $user->account_status = 'suspended';
        $user->save();

        // /logout carries `auth` but not `active`, so ending your own session
        // is never blocked.
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
