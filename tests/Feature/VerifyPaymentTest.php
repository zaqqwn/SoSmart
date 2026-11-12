<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class VerifyPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;
    private User $buyer;
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seller = $this->student('Danish', '2021000001');
        $this->buyer = $this->student('Arif', '2021000002');
        $seller = $this->seller->student->seller()->create(['qr_code_path' => 'qr/test.png', 'is_available' => false]);
        $category = Category::create(['name' => 'Printing', 'slug' => 'printing', 'type' => 'service', 'icon' => 'print']);
        $this->listing = $seller->listings()->create([
            'category_id' => $category->id, 'title' => 'Printing', 'description' => 'A4 printing', 'price' => '2.50',
        ]);
    }

    private function student(string $name, string $matric): User
    {
        $user = User::create(['name' => $name, 'email' => strtolower($name).'@student.uitm.edu.my', 'password' => 'password123']);
        $user->account_status = 'verified';
        $user->email_verified_at = now();
        $user->save();
        $user->student()->create(['matric_no' => $matric])->buyer()->create([]);
        return $user->refresh();
    }

    private function order(string $status = 'accepted', bool $receipt = true): Order
    {
        $order = Order::fromListing($this->buyer->student->buyer, $this->listing, 2);
        $order->status = $status;
        $order->save();
        if ($receipt) {
            $path = UploadedFile::fake()->image('receipt.png')->store('receipts', 'local');
            $order->payment()->create(['receipt_path' => $path]);
        }
        return $order->refresh();
    }

    private function review(Order $order, string $action = 'verify', ?string $version = null)
    {
        return $this->actingAs($this->seller)->post("/selling/orders/{$order->id}/payment/{$action}", [
            'receipt_version' => $version ?? $order->payment?->receiptVersion(),
        ]);
    }

    public function test_verifying_the_receipt_starts_work_and_records_the_time(): void
    {
        $order = $this->order();
        $this->review($order)->assertRedirect(route('selling.orders.show', $order))->assertSessionHas('status');
        $this->assertSame('in_progress', $order->refresh()->status);
        $this->assertSame('verified', $order->payment->status);
        $this->assertNotNull($order->payment->verified_at);
        $this->assertSame('5.00', $order->payment->expectedAmount());
    }

    public function test_payment_review_actions_use_themed_confirmation_dialogs(): void
    {
        $order = $this->order();

        $this->actingAs($this->seller)
            ->get("/selling/orders/{$order->id}")
            ->assertOk()
            ->assertSee('data-dialog="verifyPaymentDialog"', false)
            ->assertSee('<dialog id="verifyPaymentDialog" class="modal confirm-modal"', false)
            ->assertSee('Confirm payment')
            ->assertSee('data-dialog="rejectReceiptDialog"', false)
            ->assertSee('<dialog id="rejectReceiptDialog" class="modal confirm-modal confirm-modal-danger"', false)
            ->assertSee('The order will remain')
            ->assertDontSee("return confirm('Confirm that the full amount", false)
            ->assertDontSee("return confirm('Reject this receipt", false);
    }

    public function test_rejection_keeps_the_order_accepted_and_allows_a_replacement(): void
    {
        $order = $this->order();
        $this->review($order, 'reject')->assertSessionHas('status');
        $this->assertSame('accepted', $order->refresh()->status);
        $this->assertSame('rejected', $order->payment->status);
        $this->assertNull($order->payment->verified_at);
        $this->actingAs($this->buyer)->post("/orders/{$order->id}/pay", [
            'receipt' => UploadedFile::fake()->image('corrected.png'),
        ])->assertSessionHas('status');
        $this->assertSame('pending', $order->refresh()->payment->status);
        $this->review($order)->assertSessionHas('status');
        $this->assertSame('in_progress', $order->refresh()->status);
    }

    public function test_only_the_order_seller_can_verify_or_reject(): void
    {
        $order = $this->order();
        $other = $this->student('Mei', '2021000003');
        $other->student->seller()->create([]);
        foreach ([$this->buyer, $other] as $user) {
            foreach (['verify', 'reject'] as $action) {
                $this->actingAs($user)->post("/selling/orders/{$order->id}/payment/{$action}", [
                    'receipt_version' => $order->payment->receiptVersion(),
                ])->assertNotFound();
            }
        }
        $this->assertSame('pending', $order->refresh()->payment->status);
    }

    public function test_a_guest_cannot_review(): void
    {
        $order = $this->order();
        $this->post("/selling/orders/{$order->id}/payment/verify")->assertRedirect('/login');
    }

    public function test_an_admin_cannot_review_on_the_sellers_behalf(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uitm.edu.my', 'password' => 'password123']);
        $admin->role = 'admin';
        $admin->account_status = 'verified';
        $admin->email_verified_at = now();
        $admin->save();
        $order = $this->order();
        $this->actingAs($admin)->post("/selling/orders/{$order->id}/payment/verify")->assertForbidden();
    }

    public function test_an_order_without_a_receipt_cannot_be_verified(): void
    {
        $order = $this->order(receipt: false);
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('accepted', $order->refresh()->status);
        $this->assertNull($order->payment);
    }

    public function test_only_accepted_orders_can_have_a_receipt_reviewed(): void
    {
        foreach (['pending', 'cancelled', 'in_progress', 'delivered', 'completed'] as $status) {
            $order = $this->order($status);
            foreach (['verify', 'reject'] as $action) {
                $this->review($order, $action)->assertSessionHas('problem');
                $this->assertSame($status, $order->refresh()->status);
                $this->assertSame('pending', $order->payment->status);
                $this->assertNull($order->payment->verified_at);
            }
        }
    }

    public function test_a_review_cannot_be_repeated_or_reversed(): void
    {
        foreach (['verify', 'reject'] as $firstAction) {
            $order = $this->order();
            $this->review($order, $firstAction)->assertSessionHas('status');
            $payment = $order->refresh()->payment;
            $status = $payment->status;
            $verifiedAt = $payment->verified_at?->toDateTimeString();
            foreach (['verify', 'reject'] as $action) {
                $this->review($order, $action)->assertSessionHas('problem');
                $this->assertSame($status, $payment->refresh()->status);
                $this->assertSame($verifiedAt, $payment->verified_at?->toDateTimeString());
            }
        }
    }

    public function test_an_old_browser_tab_cannot_review_a_new_receipt(): void
    {
        $order = $this->order();
        $oldVersion = $order->payment->receiptVersion();
        $this->review($order, 'reject');
        $this->actingAs($this->buyer)->post("/orders/{$order->id}/pay", [
            'receipt' => UploadedFile::fake()->image('replacement.png'),
        ]);
        foreach (['verify', 'reject'] as $action) {
            $this->review($order, $action, $oldVersion)->assertSessionHas('problem');
            $this->assertSame('pending', $order->refresh()->payment->status);
        }
    }

    public function test_a_missing_receipt_file_cannot_be_approved(): void
    {
        $order = $this->order();
        Storage::disk('local')->delete($order->payment->receipt_path);
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('pending', $order->refresh()->payment->status);
    }

    public function test_a_cancelled_order_is_not_verified_through_a_stale_model(): void
    {
        $order = $this->order();
        $stalePayment = $order->payment;
        $stalePayment->load('order');
        $order->cancel();
        try {
            $stalePayment->verify();
            $this->fail('Verification should have been refused.');
        } catch (RuntimeException $e) {
            $this->assertSame('pending', $stalePayment->refresh()->status);
            $this->assertSame('cancelled', $order->refresh()->status);
        }
    }

    public function test_cancellation_cannot_overwrite_a_verified_order_from_a_stale_model(): void
    {
        $order = $this->order();
        $order->load('payment');
        $order->payment->verify();
        try {
            $order->cancel();
            $this->fail('Cancellation should have been refused.');
        } catch (RuntimeException $e) {
            $this->assertSame('in_progress', $order->refresh()->status);
        }
    }

    public function test_both_payment_and_order_roll_back_when_starting_work_fails(): void
    {
        $order = $this->order();
        Event::listen('eloquent.updating: '.Order::class, function (Order $order) {
            if ($order->status === 'in_progress') {
                throw new RuntimeException('Simulated save failure');
            }
        });
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('accepted', $order->refresh()->status);
        $this->assertSame('pending', $order->payment->status);
        $this->assertNull($order->payment->verified_at);
    }

    public function test_starting_work_without_verified_payment_is_refused(): void
    {
        $order = $this->order();
        $this->expectException(RuntimeException::class);
        $order->startWork();
    }

    public function test_a_stale_pending_order_cannot_be_declined_after_acceptance(): void
    {
        $stale = $this->order('pending', false);
        Order::findOrFail($stale->id)->accept();
        try {
            $stale->decline();
            $this->fail('Declining should have been refused.');
        } catch (RuntimeException $e) {
            $this->assertSame('accepted', $stale->refresh()->status);
        }
    }

    public function test_selling_count_includes_all_three_actions_and_only_your_orders(): void
    {
        $this->order('pending', false);
        $this->order('in_progress');
        $this->order('accepted');
        $this->order('accepted', false);
        $this->order('completed');
        // The seller opted out of urgent requests, which must not affect normal orders.
        foreach (['/browse', '/', '/profile', '/selling', '/orders'] as $page) {
            $this->actingAs($this->seller)->get($page)->assertOk()
                ->assertSee('aria-label="3 orders need your attention"', false);
        }
        $this->actingAs($this->buyer)->get('/browse')
            ->assertSee('aria-label="4 open orders"', false)
            ->assertDontSee('orders need your attention');
        $this->assertNull($this->buyer->student->fresh()->seller);
    }

    public function test_attention_filter_excludes_orders_waiting_on_the_buyer(): void
    {
        $needsReview = $this->order();
        $waitingForBuyer = $this->order('accepted', false);
        $this->actingAs($this->seller)->get('/selling/orders?filter=action')->assertOk()
            ->assertSee("/selling/orders/{$needsReview->id}\"", false)
            ->assertDontSee("/selling/orders/{$waitingForBuyer->id}\"", false)
            ->assertSee('check the payment receipt.');
    }

    public function test_review_controls_disappear_after_verification_and_delivery_clears_count(): void
    {
        $order = $this->order();
        $this->actingAs($this->seller)->get("/selling/orders/{$order->id}")->assertOk()->assertSee('Verify payment');
        $this->review($order);
        $this->actingAs($this->seller)->get("/selling/orders/{$order->id}")->assertOk()
            ->assertDontSee('Verify payment')->assertSee('Mark as delivered');
        $this->actingAs($this->seller)->post("/selling/orders/{$order->id}/delivered")->assertSessionHas('status');
        $this->actingAs($this->seller)->get("/selling/orders/{$order->id}")->assertOk()
            ->assertSee('The order is completed when the buyer confirms receipt.')
            ->assertDontSee('It closes on its own');
        $this->actingAs($this->buyer)->get("/orders/{$order->id}")->assertOk()
            ->assertSee('The order is completed when you confirm receipt.')
            ->assertDontSee('closes the order automatically');
        $this->actingAs($this->seller)->get('/browse')->assertDontSee('class="nav-count"', false);
        $this->actingAs($this->buyer)->post("/orders/{$order->id}/received")->assertSessionHas('status');
        $this->assertSame('completed', $order->refresh()->status);
    }

    public function test_delivery_preferences_are_shown_only_after_acceptance(): void
    {
        $this->buyer->student->buyer->update(['default_delivery_location' => 'Mawar lobby', 'delivery_notes' => 'Near the main door']);
        $order = $this->order('pending', false);
        $this->actingAs($this->seller)->get("/selling/orders/{$order->id}")->assertDontSee('Mawar lobby');
        $order->accept();
        $this->actingAs($this->seller)->get("/selling/orders/{$order->id}")->assertSee('Mawar lobby')->assertSee('Near the main door');
    }
}
