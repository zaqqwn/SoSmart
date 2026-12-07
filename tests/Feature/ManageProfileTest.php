<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UC03 View Profile, UC04 Edit Profile, UC05 Change Password,
 * UC06 Upload DuitNow QR and UC07 Update Urgent Request Availability.
 */
class ManageProfileTest extends TestCase
{
    use RefreshDatabase;

    private function student(): User
    {
        $user = User::create([
            'name'     => 'Aina Sofea',
            'email'    => 'aina@student.uitm.edu.my',
            'password' => 'secret1234',
        ]);
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $user->student()->create(['matric_no' => '2021456789'])->buyer()->create([]);

        return $user->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | The page
    |--------------------------------------------------------------------------
    */

    public function test_the_profile_page_shows_your_details(): void
    {
        $this->actingAs($this->student())
            ->get('/profile')
            ->assertOk()
            ->assertSee('Aina Sofea')
            ->assertSee('aina@student.uitm.edu.my')
            ->assertSee('2021456789');
    }

    public function test_a_buyer_only_student_gets_a_buyer_card_with_an_empty_qr_slot(): void
    {
        $this->actingAs($this->student())
            ->get('/profile')
            ->assertOk()
            ->assertSee('aria-label="Your trader card"', false)
            ->assertSee('Campus buyer')
            ->assertSee('data-trader-initials>AS<', false)
            ->assertSee('Upload your DuitNow QR below to open your own stall.')
            // The empty slot takes them to the upload field.
            ->assertSee('href="#qr_code" class="trader-qr is-empty"', false)
            ->assertDontSee('Live listings')
            ->assertSee('js/trader-card.js', false);
    }

    public function test_a_seller_card_shows_live_listings_rating_urgent_status_and_the_clipped_qr(): void
    {
        Storage::fake('public');

        $user = $this->student();
        $this->actingAs($user)->post('/profile/qr', [
            'qr_code' => UploadedFile::fake()->image('duitnow.png', 300, 300),
        ]);

        $seller   = $user->student->refresh()->seller;
        $category = \App\Models\Category::create(['name' => 'Printing', 'slug' => 'printing', 'icon' => 'print', 'type' => 'service']);
        $seller->listings()->create(['category_id' => $category->id, 'title' => 'Cheap Printing', 'description' => 'A4.', 'price' => '0.10']);
        $paused = $seller->listings()->create(['category_id' => $category->id, 'title' => 'Binding', 'description' => 'Comb.', 'price' => '3.00']);
        $paused->markUnavailable();

        $html = $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('Campus trader')
            ->assertSee('No reviews yet')
            ->assertSee('<figure class="trader-qr">', false)
            ->assertSee('alt="Your DuitNow QR code"', false)
            ->getContent();

        // One live listing (the paused one does not count), and urgent requests on.
        $this->assertMatchesRegularExpression('/<dt>Live listings<\/dt>\s*<dd>1<\/dd>/', $html);
        $this->assertMatchesRegularExpression('/<dt>Urgent requests<\/dt>\s*<dd>On<\/dd>/', $html);
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_login(): void
    {
        $this->get('/profile')->assertRedirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | Your details
    |--------------------------------------------------------------------------
    */

    public function test_the_name_and_delivery_details_can_be_saved(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/details', [
                'name'                      => 'Aina Sofea Binti Rahman',
                'default_delivery_location' => 'Kolej Mawar lobby',
                'delivery_notes'            => 'Call when you arrive.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Aina Sofea Binti Rahman', $user->refresh()->name);
        $this->assertSame('Kolej Mawar lobby', $user->student->buyer->default_delivery_location);
    }

    public function test_a_name_cannot_contain_numbers(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/details', ['name' => 'Aina 123'])
            ->assertSessionHasErrors('name');

        $this->assertSame('Aina Sofea', $user->refresh()->name);
    }

    /**
     * The email was proved by OTP and the matric number is issued by the
     * university. Neither is editable, and neither is in any $fillable, so
     * posting them changes nothing.
     */
    public function test_the_email_and_matric_number_cannot_be_changed(): void
    {
        $user = $this->student();

        $this->actingAs($user)->post('/profile/details', [
            'name'      => 'Aina Sofea',
            'email'     => 'attacker@student.uitm.edu.my',
            'matric_no' => '9999999999',
        ]);

        $this->assertSame('aina@student.uitm.edu.my', $user->refresh()->email);
        $this->assertSame('2021456789', $user->student->matric_no);
    }

    /*
    |--------------------------------------------------------------------------
    | Password
    |--------------------------------------------------------------------------
    */

    public function test_the_password_can_be_changed(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/password', [
                'current_password'      => 'secret1234',
                'password'              => 'newpass9876',
                'password_confirmation' => 'newpass9876',
            ])
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('newpass9876', $user->refresh()->password));
    }

    /**
     * Without this, a session left open on a shared campus machine would let a
     * passer-by set a new password and take the account.
     */
    public function test_the_current_password_must_be_correct(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/password', [
                'current_password'      => 'not-my-password',
                'password'              => 'newpass9876',
                'password_confirmation' => 'newpass9876',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('secret1234', $user->refresh()->password));
    }

    public function test_a_new_password_must_be_confirmed(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/password', [
                'current_password'      => 'secret1234',
                'password'              => 'newpass9876',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('secret1234', $user->refresh()->password));
    }

    /**
     * The password form lives in a <dialog>, which is shut when the page
     * loads. After a failed submit the student is redirected back, so without
     * data-open they would land on a page that looks like nothing happened
     * and never see the error.
     */
    public function test_a_failed_password_change_reopens_the_dialog(): void
    {
        $user = $this->student();

        $this->actingAs($user)->get('/profile')->assertDontSee('data-open', false);

        $this->actingAs($user)
            ->from('/profile')
            ->post('/profile/password', [
                'current_password'      => 'not-my-password',
                'password'              => 'newpass9876',
                'password_confirmation' => 'newpass9876',
            ])
            ->assertRedirect('/profile');

        // Following that redirect, the flashed errors are still in the session.
        $this->actingAs($user)
            ->get('/profile')
            ->assertSee('data-open', false)
            ->assertSee('That is not your current password.');
    }

    /*
    |--------------------------------------------------------------------------
    | The DuitNow QR
    |--------------------------------------------------------------------------
    */

    /**
     * Uploading a QR is what usually makes a student a seller: the row has to
     * exist before qr_code_path can be stored on it.
     */
    public function test_uploading_a_qr_creates_the_seller_role(): void
    {
        Storage::fake('public');

        $user = $this->student();
        $this->assertFalse($user->student->isSeller());

        $this->actingAs($user)
            ->post('/profile/qr', [
                'qr_code' => UploadedFile::fake()->image('duitnow.png', 300, 300),
            ])
            ->assertSessionHas('status');

        $seller = $user->student->refresh()->seller;

        $this->assertNotNull($seller);
        $this->assertNotNull($seller->qr_code_path);
        Storage::disk('public')->assertExists($seller->qr_code_path);

        // A new seller starts out accepting urgent requests.
        $this->assertTrue($seller->is_available);
    }

    /**
     * The stored name is generated, never the one the browser sent. A client
     * supplied name is how an upload becomes a path traversal.
     */
    public function test_the_uploaded_file_is_not_stored_under_its_original_name(): void
    {
        Storage::fake('public');

        $user = $this->student();

        $this->actingAs($user)->post('/profile/qr', [
            'qr_code' => UploadedFile::fake()->image('../../evil.png', 300, 300),
        ]);

        $path = $user->student->refresh()->seller->qr_code_path;

        $this->assertStringStartsWith('qr/', $path);
        $this->assertStringNotContainsString('..', $path);
        $this->assertStringNotContainsString('evil', $path);
    }

    public function test_replacing_the_qr_deletes_the_old_file(): void
    {
        Storage::fake('public');

        $user = $this->student();

        $this->actingAs($user)->post('/profile/qr', [
            'qr_code' => UploadedFile::fake()->image('first.png', 300, 300),
        ]);
        $first = $user->student->refresh()->seller->qr_code_path;

        $this->actingAs($user)->post('/profile/qr', [
            'qr_code' => UploadedFile::fake()->image('second.png', 300, 300),
        ]);
        $second = $user->student->refresh()->seller->qr_code_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_a_file_that_is_not_an_image_is_rejected(): void
    {
        Storage::fake('public');

        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/qr', [
                'qr_code' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
            ])
            ->assertSessionHasErrors('qr_code');

        $this->assertFalse($user->student->refresh()->isSeller());
    }

    public function test_an_image_over_two_megabytes_is_rejected(): void
    {
        Storage::fake('public');

        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/qr', [
                'qr_code' => UploadedFile::fake()->image('huge.png')->size(3000),
            ])
            ->assertSessionHasErrors('qr_code');
    }

    /*
    |--------------------------------------------------------------------------
    | Urgent request availability
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_can_turn_urgent_requests_off_and_on(): void
    {
        Storage::fake('public');

        $user = $this->student();
        $this->actingAs($user)->post('/profile/qr', [
            'qr_code' => UploadedFile::fake()->image('duitnow.png', 300, 300),
        ]);

        // Off. An unchecked box submits the hidden "0".
        $this->actingAs($user)->post('/profile/availability', ['is_available' => '0']);
        $this->assertFalse($user->student->refresh()->seller->is_available);

        // Back on.
        $this->actingAs($user)->post('/profile/availability', ['is_available' => '1']);
        $this->assertTrue($user->student->refresh()->seller->is_available);
    }

    public function test_a_student_who_is_not_a_seller_cannot_set_availability(): void
    {
        $user = $this->student();

        $this->actingAs($user)
            ->post('/profile/availability', ['is_available' => '1'])
            ->assertSessionHas('problem');

        $this->assertFalse($user->student->refresh()->isSeller());
    }

    /*
    |--------------------------------------------------------------------------
    | Notification setting (the inbox page was removed)
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_finds_the_phone_notification_setting_on_the_profile_page(): void
    {
        $user = $this->student();
        $user->student->seller()->create(['qr_code_path' => 'qr/aina.png']);

        $this->actingAs($user->refresh())->get('/profile')
            ->assertOk()
            ->assertSee('Phone notifications')
            ->assertSee('Enable phone notifications')
            ->assertSee('data-push-settings', false)
            ->assertSee('js/push-settings.js', false);
    }

    /** Push alerts are only sent to sellers, so a buyer-only student is not offered them. */
    public function test_a_buyer_only_student_is_not_offered_phone_notifications(): void
    {
        $this->actingAs($this->student())->get('/profile')
            ->assertOk()
            ->assertDontSee('Enable phone notifications')
            ->assertDontSee('js/push-settings.js', false);
    }

    public function test_the_notifications_page_and_navigation_link_no_longer_exist(): void
    {
        $user = $this->student();

        $this->actingAs($user)->get('/notifications')->assertNotFound();
        $this->actingAs($user)->post('/notifications/read-all')->assertNotFound();

        $this->actingAs($user)->get('/browse')
            ->assertOk()
            ->assertDontSee('/notifications"', false)
            ->assertDontSee('unread notification');
    }
}
