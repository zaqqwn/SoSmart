<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * How a failed form submit is shown: the per-form error summary
 * (partials/error-summary), red radio-card groups, errors printed directly
 * under their input, and form-errors.js on every layout.
 *
 * Validation rules themselves are covered by each use case's own tests;
 * these check that the student can SEE what went wrong.
 */
class FormErrorDisplayTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric, ?string $qr = null): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);

        if ($qr !== null) {
            $student->seller()->create(['qrCodePath' => $qr]);
        }

        return $user->refresh();
    }

    private function arif(): User
    {
        return $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
    }

    private function danish(): User
    {
        return $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', 'qr/danish.png');
    }

    /*
    |--------------------------------------------------------------------------
    | Error summary on long forms
    |--------------------------------------------------------------------------
    */

    public function test_a_failed_urgent_request_lists_each_problem_and_marks_the_category_cards(): void
    {
        $this->actingAs($this->arif())
            ->from('/urgent-requests/create')
            ->followingRedirects()
            ->post('/urgent-requests', ['urgentReqCompensation' => '-5'])
            ->assertOk()
            ->assertSee('data-error-summary', false)
            ->assertSee('2 things need fixing')
            ->assertSee('href="#categoryID"', false)
            ->assertSee('href="#urgentReqCompensation"', false)
            // The link target exists: the first radio carries the group id.
            ->assertSee('id="categoryID"', false)
            ->assertSee('has-error', false)
            // The message sits under the box, before the grey hint.
            ->assertSeeInOrder([
                'id="urgentReqCompensation"',
                'The price must be at least RM0.01.',
                'Sellers see this price and accept it as it is.',
            ], false);
    }

    public function test_a_failed_item_links_option_errors_to_their_own_boxes(): void
    {
        $this->actingAs($this->danish())
            ->from('/selling/create')
            ->followingRedirects()
            ->post('/selling', [
                'categoryID'  => $this->printing->categoryID,
                'itemTitle'        => '',
                'itemDesc'  => 'Black and white A4.',
                'pricing_mode' => 'options',
                'options'      => [
                    ['optionName' => '', 'optionPrice' => '5.00'],
                    ['optionName' => 'Colour', 'optionPrice' => '6.00'],
                ],
            ])
            ->assertOk()
            ->assertSee('2 things need fixing')
            ->assertSee('href="#itemTitle"', false)
            ->assertSee('href="#options_0_optionName"', false)
            ->assertSee('id="options_0_optionName"', false)
            ->assertDontSee('id="option_name_0"', false);
    }

    public function test_the_register_summary_counts_every_missing_field(): void
    {
        $this->from('/register')
            ->followingRedirects()
            ->post('/register', [])
            ->assertOk()
            // The confirmation rule reports on `password`, so four, not five.
            ->assertSee('4 things need fixing')
            ->assertSeeInOrder(['href="#userName"', 'href="#matricNo"', 'href="#roleChoice"', 'href="#userPass"'], false)
            ->assertSee('js/form-errors.js', false);
    }

    public function test_one_problem_reads_in_the_singular(): void
    {
        $this->actingAs($this->arif())
            ->from('/profile')
            ->followingRedirects()
            ->post('/profile/details', ['userName' => ''])
            ->assertOk()
            ->assertSee('1 thing needs fixing')
            ->assertSee('href="#userName"', false);
    }

    public function test_a_password_mistake_stays_in_its_dialog_and_out_of_the_details_summary(): void
    {
        $this->actingAs($this->arif())
            ->from('/profile')
            ->followingRedirects()
            ->post('/profile/password', [
                'current_password'      => 'not-my-password1',
                'userPass'              => 'newsecret123',
                'userPass_confirmation' => 'newsecret123',
            ])
            ->assertOk()
            ->assertSee('data-open', false)
            ->assertDontSee('data-error-summary', false)
            // The password box itself turns red, not only the message. No
            // other profile field has an error, so this can only be it.
            ->assertSee('input-error', false);
    }

    public function test_a_missing_qr_file_is_explained_in_plain_words(): void
    {
        $this->actingAs($this->arif())
            ->from('/profile')
            ->followingRedirects()
            ->post('/profile/qr', [])
            ->assertOk()
            ->assertSee('Choose the image of your DuitNow QR first.')
            ->assertDontSee('The qr code field is required.');
    }

    public function test_a_page_without_errors_has_no_summary(): void
    {
        $this->actingAs($this->arif())
            ->get('/urgent-requests/create')
            ->assertOk()
            ->assertDontSee('data-error-summary', false)
            ->assertDontSee('has-error', false)
            ->assertSee('js/form-errors.js', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Short forms: no summary, but the field itself is marked
    |--------------------------------------------------------------------------
    */

    public function test_a_review_without_a_rating_marks_the_star_group(): void
    {
        $buyer  = $this->arif();
        $seller = $this->danish();

        $item = $seller->student->seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
        ]);

        $order = Order::fromItem($buyer->student->buyer, $item, 10);
        $order->orderStatus = 'completed';
        $order->save();

        $this->actingAs($buyer)
            ->from("/orders/{$order->orderID}")
            ->followingRedirects()
            ->post("/orders/{$order->orderID}/review", [])
            ->assertOk()
            ->assertSee('has-error', false)
            ->assertSee('id="reviewRating"', false)
            ->assertDontSee('data-error-summary', false);
    }

    public function test_a_stale_receipt_review_no_longer_tells_the_seller_to_reload(): void
    {
        $buyer  = $this->arif();
        $seller = $this->danish();

        $item = $seller->student->seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
        ]);

        $order = Order::fromItem($buyer->student->buyer, $item, 10);
        $order->orderStatus = 'accepted';
        $order->save();
        $order->payment()->create(['receiptPath' => 'receipts/first.png']);

        // A verify form missing its receipt fingerprint fails validation.
        $this->actingAs($seller)
            ->from("/selling/orders/{$order->orderID}")
            ->followingRedirects()
            ->post("/selling/orders/{$order->orderID}/payment/verify", [])
            ->assertOk()
            ->assertSee('Check the receipt above, then verify or reject it again.')
            ->assertDontSee('Reload this page');
    }
}
