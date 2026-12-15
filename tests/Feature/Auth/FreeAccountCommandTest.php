<?php

namespace Tests\Feature\Auth;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Development command sosmart:free-account: parks an account so UC01 Register Account
 * can be rehearsed again with the same student email and matric number.
 */
class FreeAccountCommandTest extends TestCase
{
    use RefreshDatabase;

    private array $form = [
        'userName'              => 'Aina Sofea',
        'matricNo'              => '2021456789',
        'userEmail'             => '2021456789@student.uitm.edu.my',
        'userPass'              => 'secret1234',
        'userPass_confirmation' => 'secret1234',
    ];

    public function test_parked_account_keeps_its_rows_and_frees_email_and_matric(): void
    {
        Mail::fake();
        $this->post('/register', $this->form)->assertRedirect('/verify');
        $old = User::where('userEmail', '2021456789@student.uitm.edu.my')->firstOrFail();

        $this->artisan('sosmart:free-account', ['matric' => '2021456789'])->assertSuccessful();

        $old->refresh();
        $this->assertSame('parked1-2021456789@student.uitm.edu.my', $old->userEmail);
        $this->assertSame('P1-2021456789', $old->student->matricNo);
        $this->assertNotNull($old->student->buyer, 'the parked account keeps its buyer row');

        // The same email and matric number now register as a brand-new account.
        auth()->logout();
        $this->post('/register', $this->form)->assertRedirect('/verify');
        $new = User::where('userEmail', '2021456789@student.uitm.edu.my')->firstOrFail();
        $this->assertNotSame($old->getKey(), $new->getKey());
        $this->assertSame('unverified', $new->accountStatus);
    }

    public function test_parking_twice_uses_the_next_number(): void
    {
        Mail::fake();
        $this->post('/register', $this->form);
        $this->artisan('sosmart:free-account', ['matric' => '2021456789'])->assertSuccessful();
        auth()->logout();
        $this->post('/register', $this->form);
        $this->artisan('sosmart:free-account', ['matric' => '2021456789'])->assertSuccessful();

        $this->assertTrue(Student::where('matricNo', 'P1-2021456789')->exists());
        $this->assertTrue(Student::where('matricNo', 'P2-2021456789')->exists());
        $this->assertFalse(Student::where('matricNo', '2021456789')->exists());
    }

    public function test_rejects_a_malformed_matric_and_is_a_no_op_when_already_free(): void
    {
        $this->artisan('sosmart:free-account', ['matric' => 'abc'])->assertFailed();
        $this->artisan('sosmart:free-account', ['matric' => '2099999999'])->assertSuccessful();
    }
}
