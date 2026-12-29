<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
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
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->seller = $this->student('Danish', '2021000001');
        $this->buyer = $this->student('Arif', '2021000002');
        $seller = $this->seller->student->seller()->create(['qrCodePath' => 'qr/test.png', 'isAvailable' => false]);
        $category = Category::create(['categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryType' => 'service', 'categoryIcon' => 'print']);
        $this->item = $seller->items()->create([
            'categoryID' => $category->categoryID, 'itemTitle' => 'Printing', 'itemDesc' => 'A4 printing', 'itemPrice' => '2.50',
        ]);
    }

    private function student(string $name, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => strtolower($name).'@student.uitm.edu.my', 'userPass' => 'password123']);
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);
        return $user->refresh();
    }

    private function order(string $status = 'accepted', bool $receipt = true): Order
    {
        $order = Order::fromItem($this->buyer->student->buyer, $this->item, 2);
        $order->orderStatus = $status;
        $order->save();
        if ($receipt) {
            $path = UploadedFile::fake()->image('receipt.png')->store('receipts', 'local');
            $order->payment()->create(['receiptPath' => $path]);
        }
        return $order->refresh();
    }

    private function review(Order $order, string $action = 'verify', ?string $version = null)
    {
        return $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/payment/{$action}", [
            'receipt_version' => $version ?? $order->payment?->receiptVersion(),
        ]);
    }

    public function test_verifying_the_receipt_starts_work_and_records_the_time(): void
    {
        $order = $this->order();
        $this->review($order)->assertRedirect(route('selling.orders.show', $order))->assertSessionHas('status');
        $this->assertSame('in_progress', $order->refresh()->orderStatus);
        $this->assertSame('verified', $order->payment->paymentStatus);
        $this->assertNotNull($order->payment->paymentVerifiedAt);
        $this->assertSame('5.00', $order->payment->expectedAmount());
    }

    public function test_payment_review_actions_use_themed_confirmation_dialogs(): void
    {
        $order = $this->order();

        $this->actingAs($this->seller)
            ->get("/selling/orders/{$order->orderID}")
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
        $this->assertSame('accepted', $order->refresh()->orderStatus);
        $this->assertSame('rejected', $order->payment->paymentStatus);
        $this->assertNull($order->payment->paymentVerifiedAt);
        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/pay", [
            'receipt' => UploadedFile::fake()->image('corrected.png'),
        ])->assertSessionHas('status');
        $this->assertSame('pending', $order->refresh()->payment->paymentStatus);
        $this->review($order)->assertSessionHas('status');
        $this->assertSame('in_progress', $order->refresh()->orderStatus);
    }

    public function test_only_the_order_seller_can_verify_or_reject(): void
    {
        $order = $this->order();
        $other = $this->student('Mei', '2021000003');
        $other->student->seller()->create([]);
        foreach ([$this->buyer, $other] as $user) {
            foreach (['verify', 'reject'] as $action) {
                $this->actingAs($user)->post("/selling/orders/{$order->orderID}/payment/{$action}", [
                    'receipt_version' => $order->payment->receiptVersion(),
                ])->assertNotFound();
            }
        }
        $this->assertSame('pending', $order->refresh()->payment->paymentStatus);
    }

    public function test_a_guest_cannot_review(): void
    {
        $order = $this->order();
        $this->post("/selling/orders/{$order->orderID}/payment/verify")->assertRedirect('/login');
    }

    public function test_an_admin_cannot_review_on_the_sellers_behalf(): void
    {
        $admin = User::create(['userName' => 'Admin', 'userEmail' => 'admin@uitm.edu.my', 'userPass' => 'password123']);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();
        $order = $this->order();
        $this->actingAs($admin)->post("/selling/orders/{$order->orderID}/payment/verify")->assertForbidden();
    }

    public function test_an_order_without_a_receipt_cannot_be_verified(): void
    {
        $order = $this->order(receipt: false);
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('accepted', $order->refresh()->orderStatus);
        $this->assertNull($order->payment);
    }

    public function test_only_accepted_orders_can_have_a_receipt_reviewed(): void
    {
        foreach (['pending', 'cancelled', 'in_progress', 'delivered', 'completed'] as $status) {
            $order = $this->order($status);
            foreach (['verify', 'reject'] as $action) {
                $this->review($order, $action)->assertSessionHas('problem');
                $this->assertSame($status, $order->refresh()->orderStatus);
                $this->assertSame('pending', $order->payment->paymentStatus);
                $this->assertNull($order->payment->paymentVerifiedAt);
            }
        }
    }

    public function test_a_review_cannot_be_repeated_or_reversed(): void
    {
        foreach (['verify', 'reject'] as $firstAction) {
            $order = $this->order();
            $this->review($order, $firstAction)->assertSessionHas('status');
            $payment = $order->refresh()->payment;
            $status = $payment->paymentStatus;
            $verifiedAt = $payment->paymentVerifiedAt?->toDateTimeString();
            foreach (['verify', 'reject'] as $action) {
                $this->review($order, $action)->assertSessionHas('problem');
                $this->assertSame($status, $payment->refresh()->paymentStatus);
                $this->assertSame($verifiedAt, $payment->paymentVerifiedAt?->toDateTimeString());
            }
        }
    }

    public function test_an_old_browser_tab_cannot_review_a_new_receipt(): void
    {
        $order = $this->order();
        $oldVersion = $order->payment->receiptVersion();
        $this->review($order, 'reject');
        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/pay", [
            'receipt' => UploadedFile::fake()->image('replacement.png'),
        ]);
        foreach (['verify', 'reject'] as $action) {
            $this->review($order, $action, $oldVersion)->assertSessionHas('problem');
            $this->assertSame('pending', $order->refresh()->payment->paymentStatus);
        }
    }

    public function test_a_missing_receipt_file_cannot_be_approved(): void
    {
        $order = $this->order();
        Storage::disk('local')->delete($order->payment->receiptPath);
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('pending', $order->refresh()->payment->paymentStatus);
    }

    public function test_a_cancelled_order_is_not_verified_through_a_stale_model(): void
    {
        $order = $this->order();
        $stalePayment = $order->payment;
        $stalePayment->load('order');
        // Set directly: cancel() refuses while a receipt is waiting, but older
        // orders cancelled before that rule can still look like this.
        $order->forceFill(['orderStatus' => 'cancelled'])->save();
        try {
            $stalePayment->verify();
            $this->fail('Verification should have been refused.');
        } catch (RuntimeException $e) {
            $this->assertSame('pending', $stalePayment->refresh()->paymentStatus);
            $this->assertSame('cancelled', $order->refresh()->orderStatus);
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
            $this->assertSame('in_progress', $order->refresh()->orderStatus);
        }
    }

    public function test_both_payment_and_order_roll_back_when_starting_work_fails(): void
    {
        $order = $this->order();
        Event::listen('eloquent.updating: '.Order::class, function (Order $order) {
            if ($order->orderStatus === 'in_progress') {
                throw new RuntimeException('Simulated save failure');
            }
        });
        $this->review($order)->assertSessionHas('problem');
        $this->assertSame('accepted', $order->refresh()->orderStatus);
        $this->assertSame('pending', $order->payment->paymentStatus);
        $this->assertNull($order->payment->paymentVerifiedAt);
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
        Order::findOrFail($stale->orderID)->accept();
        try {
            $stale->decline();
            $this->fail('Declining should have been refused.');
        } catch (RuntimeException $e) {
            $this->assertSame('accepted', $stale->refresh()->orderStatus);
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
            ->assertSee("/selling/orders/{$needsReview->orderID}\"", false)
            ->assertDontSee("/selling/orders/{$waitingForBuyer->orderID}\"", false)
            ->assertSee('check the payment receipt.');
    }

    public function test_review_controls_disappear_after_verification_and_delivery_clears_count(): void
    {
        $order = $this->order();
        $this->actingAs($this->seller)->get("/selling/orders/{$order->orderID}")->assertOk()->assertSee('Verify payment');
        $this->review($order);
        $this->actingAs($this->seller)->get("/selling/orders/{$order->orderID}")->assertOk()
            ->assertDontSee('Verify payment')->assertSee('Mark as delivered');
        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/delivered")->assertSessionHas('status');
        $this->actingAs($this->seller)->get("/selling/orders/{$order->orderID}")->assertOk()
            ->assertSee('The order is completed when the buyer confirms receipt.')
            ->assertDontSee('It closes on its own');
        $this->actingAs($this->buyer)->get("/orders/{$order->orderID}")->assertOk()
            ->assertSee('The order is completed when you confirm receipt.')
            ->assertDontSee('closes the order automatically');
        $this->actingAs($this->seller)->get('/browse')->assertDontSee('class="nav-count"', false);
        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/received")->assertSessionHas('status');
        $this->assertSame('completed', $order->refresh()->orderStatus);
    }

    public function test_delivery_preferences_are_shown_only_after_acceptance(): void
    {
        $this->buyer->student->buyer->update(['defaultLocation' => 'Mawar lobby', 'deliveryNotes' => 'Near the main door']);
        $order = $this->order('pending', false);
        $this->actingAs($this->seller)->get("/selling/orders/{$order->orderID}")->assertDontSee('Mawar lobby');
        $order->accept();
        $this->actingAs($this->seller)->get("/selling/orders/{$order->orderID}")->assertSee('Mawar lobby')->assertSee('Near the main door');
    }
}
