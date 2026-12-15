<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Shared message boxes (partials/alert and partials/flash-messages).
 *
 * Green means it worked, red means the action did not happen, amber means
 * something is waiting for the student. A refused action must never print
 * in the amber that Urgent Request and the Selling pages use.
 */
class FlashMessageTest extends TestCase
{
    use RefreshDatabase;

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

    private function admin(): User
    {
        $user = User::create(['userName' => 'Encik Rahman', 'userEmail' => 'rahman@uitm.edu.my', 'userPass' => 'password123']);
        $user->role = 'admin';
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $user->admin()->create(['staffID' => 'STAFF001']);

        return $user->refresh();
    }

    private function order(User $buyer, User $seller, string $status): Order
    {
        $category = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);

        $item = $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
        ]);

        $order = Order::fromItem($buyer->student->buyer, $item, 10);

        if ($status !== 'pending') {
            $order->orderStatus = $status;
            $order->save();
        }

        return $order->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Flash messages after a redirect
    |--------------------------------------------------------------------------
    */

    public function test_a_refused_action_is_reported_in_red_with_a_title(): void
    {
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $seller = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', 'qr/danish.png');
        $order  = $this->order($buyer, $seller, 'pending');

        $this->actingAs($buyer)
            ->followingRedirects()
            ->get("/orders/{$order->orderID}/pay")
            ->assertOk()
            ->assertSee('alert alert-danger flash-message', false)
            ->assertSee('role="alert"', false)
            ->assertSee('Couldn’t do that')
            ->assertSee('Wait for the seller to accept before paying.')
            ->assertDontSee('alert-warning', false);
    }

    public function test_good_news_is_reported_in_green_and_announced_politely(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)
            ->withSession(['status' => 'Order cancelled.'])
            ->get('/browse')
            ->assertOk()
            ->assertSee('alert alert-success flash-message', false)
            ->assertSee('role="status"', false)
            ->assertSee('Done')
            ->assertSee('Order cancelled.');
    }

    public function test_a_flash_message_close_button_stays_hidden_until_javascript_reveals_it(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)
            ->withSession(['problem' => 'This seller is not currently accepting orders.'])
            ->get('/browse')
            ->assertSee('data-alert-close hidden aria-label="Close this message"', false)
            ->assertSee('js/alerts.js', false);
    }

    public function test_flash_message_text_is_escaped(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)
            ->withSession(['problem' => '<script>alert("x")</script> refused'])
            ->get('/browse')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; refused', false)
            ->assertDontSee('<script>alert("x")</script>', false);
    }

    public function test_a_page_without_a_message_prints_no_message_box(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)
            ->get('/browse')
            ->assertOk()
            ->assertDontSee('flash-message', false)
            ->assertDontSee('data-alert-close', false);
    }

    public function test_the_admin_workspace_uses_the_same_red_problem_box(): void
    {
        $this->actingAs($this->admin())
            ->withSession(['problem' => 'This account changed after the page was opened. Check its current status below, then try again.'])
            ->get('/admin')
            ->assertOk()
            ->assertSee('alert alert-danger flash-message', false)
            ->assertSee('Couldn’t do that')
            ->assertSee('js/alerts.js', false)
            ->assertDontSee('alert-warning', false);
    }

    public function test_the_login_page_shows_its_message_in_the_shared_box(): void
    {
        $this->withSession(['status' => 'Account verified. You may log in.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('alert alert-success flash-message', false)
            ->assertSee('Account verified. You may log in.')
            ->assertDontSee('style="margin-top: 20px;"', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Notices printed inside a page
    |--------------------------------------------------------------------------
    */

    public function test_a_rejected_receipt_is_red_and_cannot_be_closed(): void
    {
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $seller = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', 'qr/danish.png');
        $order  = $this->order($buyer, $seller, 'accepted');

        $payment = $order->payment()->create(['receiptPath' => 'receipts/first.png']);
        $payment->paymentStatus = 'rejected';
        $payment->save();

        $this->actingAs($buyer)
            ->get("/orders/{$order->orderID}/pay")
            ->assertOk()
            ->assertSee('alert alert-danger', false)
            ->assertSee('Receipt rejected')
            ->assertSee('Danish Haikal could not match that receipt to a transfer.')
            // It describes the order's current state, so it stays until fixed.
            ->assertDontSee('data-alert-close', false);
    }

    public function test_a_missing_qr_is_an_amber_prompt_not_an_error(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)
            ->get('/profile')
            ->assertOk()
            ->assertSee('alert alert-warning', false)
            ->assertSee('No DuitNow QR yet')
            ->assertDontSee('alert-danger', false);
    }
}
