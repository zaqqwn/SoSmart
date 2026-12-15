<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\Buyer;
use App\Models\Student;
use App\Models\User;
use App\Services\EmailOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * UC01 Register Account, which always ends with its email OTP step.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $valid = [
        'userName'                => 'Aina Sofea',
        'matricNo'             => '2021456789',
        'userEmail'                => 'aina@student.uitm.edu.my',
        'userPass'              => 'secret1234',
        'userPass_confirmation' => 'secret1234',
    ];

    public function test_registration_creates_user_student_and_buyer(): void
    {
        Mail::fake();

        $this->post('/register', $this->valid)->assertRedirect('/verify');

        $user = User::where('userEmail', 'aina@student.uitm.edu.my')->first();

        $this->assertNotNull($user);
        $this->assertSame('Aina Sofea', $user->userName);
        $this->assertInstanceOf(Student::class, $user->student);
        $this->assertSame('2021456789', $user->student->matricNo);
        $this->assertInstanceOf(Buyer::class, $user->student->buyer);

        // A student becomes a seller by publishing an item, not at sign-up.
        $this->assertNull($user->student->seller);
    }

    public function test_new_account_is_unverified_and_not_an_admin(): void
    {
        Mail::fake();

        // Privileged fields submitted with the form must be discarded.
        $this->post('/register', $this->valid + [
            'role'           => 'admin',
            'accountStatus' => 'verified',
        ]);

        $user = User::where('userEmail', 'aina@student.uitm.edu.my')->first();

        $this->assertSame('student', $user->role);
        $this->assertSame('unverified', $user->accountStatus);
        $this->assertNull($user->userVerifiedAt);
    }

    public function test_password_is_hashed_not_stored_in_plain_text(): void
    {
        Mail::fake();

        $this->post('/register', $this->valid);

        $user = User::where('userEmail', 'aina@student.uitm.edu.my')->first();

        $this->assertNotSame('secret1234', $user->userPass);
        $this->assertTrue(password_verify('secret1234', $user->userPass));
    }

    public function test_registration_sends_an_otp_email(): void
    {
        Mail::fake();

        $this->post('/register', $this->valid);

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) {
            return $mail->hasTo('aina@student.uitm.edu.my')
                && strlen($mail->code) === EmailOtp::LENGTH
                && ctype_digit($mail->code);
        });
    }

    public function test_only_uitm_student_addresses_are_accepted(): void
    {
        Mail::fake();

        foreach (['aina@gmail.com', 'aina@uitm.edu.my', 'aina@student.um.edu.my'] as $email) {
            $this->post('/register', array_merge($this->valid, ['userEmail' => $email]))
                ->assertSessionHasErrors('userEmail');
        }

        $this->assertSame(0, User::count());
    }

    public function test_the_domain_check_is_case_insensitive(): void
    {
        Mail::fake();

        $this->post('/register', array_merge($this->valid, ['userEmail' => 'Aina@Student.UiTM.edu.my']))
            ->assertSessionHasNoErrors();

        // Stored lower case so the address has one canonical form.
        $this->assertDatabaseHas('users', ['userEmail' => 'aina@student.uitm.edu.my']);
    }

    public function test_email_and_matric_number_must_be_unique(): void
    {
        Mail::fake();

        $this->post('/register', $this->valid);

        $this->post('/register', array_merge($this->valid, ['matricNo' => '2029999999']))
            ->assertSessionHasErrors('userEmail');

        $this->post('/register', array_merge($this->valid, ['userEmail' => 'other@student.uitm.edu.my']))
            ->assertSessionHasErrors('matricNo');

        $this->assertSame(1, User::count());
    }

    public function test_password_must_be_confirmed_and_strong_enough(): void
    {
        Mail::fake();

        $this->post('/register', array_merge($this->valid, ['userPass_confirmation' => 'different']))
            ->assertSessionHasErrors('userPass');

        $this->post('/register', array_merge($this->valid, [
            'userPass'              => 'short1',
            'userPass_confirmation' => 'short1',
        ]))->assertSessionHasErrors('userPass');

        $this->assertSame(0, User::count());
    }

    public function test_a_name_cannot_contain_numbers(): void
    {
        Mail::fake();

        foreach (['Aina2', 'A1na Sofea', '12345'] as $name) {
            $this->post('/register', array_merge($this->valid, ['userName' => $name]))
                ->assertSessionHasErrors('userName');
        }

        $this->assertSame(0, User::count());
    }

    public function test_real_malaysian_names_are_accepted(): void
    {
        Mail::fake();

        // Apostrophes, hyphens, full stops and the slash in "a/l" all occur in
        // genuine names and must not be rejected by the no-digits rule.
        $names = ['Nur\'ain Batrisyia', 'Siti-Aishah Rahman', 'Md. Faiz Abdullah', 'Muthu a/l Samy'];

        foreach ($names as $i => $name) {
            $this->post('/register', array_merge($this->valid, [
                'userName'      => $name,
                'userEmail'     => "student{$i}@student.uitm.edu.my",
                'matricNo' => '20200000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]))->assertSessionHasNoErrors();
        }

        $this->assertSame(count($names), User::count());
    }

    public function test_matric_number_must_be_exactly_ten_digits(): void
    {
        Mail::fake();

        foreach (['202145678', '20214567890', '2021abc789', '', '2021 456789'] as $matric) {
            $this->post('/register', array_merge($this->valid, ['matricNo' => $matric]))
                ->assertSessionHasErrors('matricNo');
        }

        $this->assertSame(0, User::count());
    }

    public function test_client_side_rules_cannot_be_bypassed(): void
    {
        Mail::fake();

        // A request that skips the browser entirely — the server must still
        // apply every rule the JavaScript applies.
        $this->post('/register', [
            'userName'                  => 'Hacker 99',
            'matricNo'             => '1',
            'userEmail'                 => 'attacker@gmail.com',
            'userPass'              => 'abc',
            'userPass_confirmation' => 'abc',
        ])->assertSessionHasErrors(['userName', 'matricNo', 'userEmail', 'userPass']);

        $this->assertSame(0, User::count());
    }

    public function test_nothing_is_written_when_validation_fails(): void
    {
        Mail::fake();

        $this->post('/register', array_merge($this->valid, ['userEmail' => 'aina@gmail.com']));

        $this->assertSame(0, User::count());
        $this->assertSame(0, Student::count());
        $this->assertSame(0, Buyer::count());
        Mail::assertNothingSent();
    }
}
