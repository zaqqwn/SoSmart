<?php

namespace Tests\Feature;

use App\Models\Buyer;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC11 View Order and UC12 Cancel Order.
 */
class TrackOrderTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);

        $danish = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');
        $this->seller = $danish->student->seller()->create([]);
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);

        return $user->refresh();
    }

    private function arif(): User
    {
        return $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
    }

    private function item(string $title = 'Cheap Printing', string $price = '0.10'): Item
    {
        return $this->seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => $title,
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => $price,
            'itemPriceUnit'  => 'per page',
        ]);
    }

    private function orderFor(Buyer $buyer, string $status = 'pending', int $quantity = 10): Order
    {
        $order = Order::fromItem($buyer, $this->item(), $quantity);

        if ($status !== 'pending') {
            $order->orderStatus = $status;
            $order->save();
        }

        return $order->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | The list
    |--------------------------------------------------------------------------
    */

    public function test_the_list_shows_only_your_own_orders(): void
    {
        $arif  = $this->arif();
        $mei   = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $mine   = $this->orderFor($arif->student->buyer);
        $theirs = $this->orderFor($mei->student->buyer);

        $this->actingAs($arif)
            ->get('/orders')
            ->assertOk()
            ->assertSee("/orders/{$mine->orderID}\"", false)
            ->assertDontSee("/orders/{$theirs->orderID}\"", false);
    }

    public function test_the_default_view_hides_finished_orders(): void
    {
        $arif = $this->arif();

        $open = $this->orderFor($arif->student->buyer, 'pending');
        $done = $this->orderFor($arif->student->buyer, 'completed');

        // Default filter is 'open'.
        $this->actingAs($arif)->get('/orders')
            ->assertSee("/orders/{$open->orderID}\"", false)
            ->assertDontSee("/orders/{$done->orderID}\"", false);

        // ...but they are one click away.
        $this->actingAs($arif)->get('/orders?filter=completed')
            ->assertSee("/orders/{$done->orderID}\"", false)
            ->assertDontSee("/orders/{$open->orderID}\"", false);
    }

    public function test_order_rows_show_the_item_photo_or_category_fallback(): void
    {
        $arif = $this->arif();

        $withPhoto = $this->item('Photo Printing');
        $withPhoto->itemImage = 'items/printing-service.jpg';
        $withPhoto->save();
        Order::fromItem($arif->student->buyer, $withPhoto, 1);

        // This second order has no uploaded image, so its category icon fills
        // the same thumbnail position rather than leaving a blank row.
        Order::fromItem($arif->student->buyer, $this->item('Plain Printing'), 1);

        $this->actingAs($arif)->get('/orders?filter=all')
            ->assertOk()
            ->assertSee('class="order-thumb', false)
            ->assertSee('storage/items/printing-service.jpg', false)
            ->assertSee('order-thumb-fallback', false);
    }

    public function test_my_orders_navigation_count_includes_only_open_orders(): void
    {
        $arif = $this->arif();

        foreach (['pending', 'accepted', 'in_progress', 'delivered', 'completed', 'cancelled'] as $status) {
            $this->orderFor($arif->student->buyer, $status);
        }

        // Another buyer's order must never increase Arif's navigation count.
        $mei = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');
        $this->orderFor($mei->student->buyer, 'pending');

        $this->actingAs($arif)->get('/browse')
            ->assertOk()
            ->assertSee('aria-label="4 open orders"', false);
    }

    public function test_a_buyer_with_no_orders_sees_the_empty_state(): void
    {
        $this->actingAs($this->arif())
            ->get('/orders')
            ->assertOk()
            ->assertSee('Nothing here yet');
    }

    /**
     * A student who has never bought anything has no buyers row. That is an
     * empty list, not an error — and viewing the page must not create the row,
     * because a GET request should not write to the database.
     */
    public function test_a_student_with_no_buyer_row_sees_an_empty_list_not_an_error(): void
    {
        $farah = $this->student('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899');
        $farah->student->buyer()->delete();
        // Seller only (19 December 2026): a student always keeps one role.
        $farah->student->seller()->create(['qrCodePath' => 'qr/farah.png']);

        $this->actingAs($farah->refresh())
            ->get('/orders')
            ->assertOk()
            ->assertSee('Nothing here yet')
            ->assertDontSee('Only student accounts');

        $this->assertFalse($farah->student->isBuyer());
    }

    /**
     * ...and ordering does not make them one either (19 December 2026): a
     * seller-only student turns buying on in their profile first.
     */
    public function test_a_seller_only_student_is_told_to_turn_buying_on(): void
    {
        $farah = $this->student('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899');
        $farah->student->buyer()->delete();
        $farah->student->seller()->create(['qrCodePath' => 'qr/farah.png']);
        $farah = $farah->refresh();

        $item = $this->item();

        $this->actingAs($farah)
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 3])
            ->assertSessionHas('problem', 'Turn on buying in your profile to order.');

        $this->assertFalse($farah->student->refresh()->isBuyer());
        $this->assertSame(0, Order::count());
    }

    /*
    |--------------------------------------------------------------------------
    | One order
    |--------------------------------------------------------------------------
    */

    public function test_the_detail_page_shows_the_order(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'pending', 35);

        $this->actingAs($arif)
            ->get("/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertSee('Danish Haikal')
            ->assertSee('Waiting for seller')
            // 0.10 x 35, calculated with bcmul.
            ->assertSee('RM3.50');
    }

    /**
     * The important one. An order is loaded through the signed-in buyer's own
     * relation, so another student's order is simply not found — and 404
     * rather than 403, which would confirm the order exists.
     */
    public function test_a_buyer_cannot_open_another_buyers_order(): void
    {
        $arif = $this->arif();
        $mei  = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->orderFor($mei->student->buyer);

        $this->actingAs($arif)
            ->get("/orders/{$theirs->orderID}")
            ->assertNotFound();
    }

    public function test_a_buyer_cannot_cancel_another_buyers_order(): void
    {
        $arif = $this->arif();
        $mei  = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->orderFor($mei->student->buyer);

        $this->actingAs($arif)
            ->post("/orders/{$theirs->orderID}/cancel")
            ->assertNotFound();

        $this->assertSame('pending', $theirs->refresh()->orderStatus);
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_login(): void
    {
        $this->get('/orders')->assertRedirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Order — the alternate flow
    |--------------------------------------------------------------------------
    */

    public function test_a_pending_order_can_be_cancelled(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'pending');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/cancel")
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $order->refresh()->orderStatus);
    }

    public function test_an_order_already_in_progress_cannot_be_cancelled(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'in_progress');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/cancel")
            ->assertRedirect()
            ->assertSessionHas('problem');

        $this->assertSame('in_progress', $order->refresh()->orderStatus);
    }

    public function test_the_cancel_button_is_hidden_once_the_order_is_in_progress(): void
    {
        $arif = $this->arif();

        $pending = $this->orderFor($arif->student->buyer, 'pending');
        $working = $this->orderFor($arif->student->buyer, 'in_progress');

        $this->actingAs($arif)->get("/orders/{$pending->orderID}")
            ->assertSee('Cancel this order');

        $this->actingAs($arif)->get("/orders/{$working->orderID}")
            ->assertDontSee('Cancel this order');
    }

    /**
     * A waiting receipt means the buyer says they have paid. SoSmart cannot
     * return money, so the order stays open until the seller has checked it.
     */
    public function test_an_order_with_a_receipt_waiting_to_be_checked_cannot_be_cancelled(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'accepted');
        $order->payment()->create(['receiptPath' => 'receipts/proof.png']);

        $this->actingAs($arif)->get("/orders/{$order->orderID}")
            ->assertOk()
            ->assertDontSee('Cancel this order');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/cancel")
            ->assertRedirect()
            ->assertSessionHas('problem');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    /** A rejected receipt means no money arrived, so the buyer may walk away. */
    public function test_an_order_can_be_cancelled_again_after_the_receipt_is_rejected(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'accepted');

        $payment = $order->payment()->create(['receiptPath' => 'receipts/proof.png']);
        $payment->paymentStatus = 'rejected';
        $payment->save();

        $this->actingAs($arif)->get("/orders/{$order->orderID}")
            ->assertSee('Cancel this order')
            ->assertSee('You can cancel free of charge until you upload a receipt.');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/cancel")
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $order->refresh()->orderStatus);
    }

    /** The page was opened before the receipt was uploaded in another tab. */
    public function test_a_stale_order_cannot_be_cancelled_after_a_receipt_is_uploaded(): void
    {
        $order = $this->orderFor($this->arif()->student->buyer, 'accepted');
        $order->load('payment');
        $order->payment()->create(['receiptPath' => 'receipts/proof.png']);

        try {
            $order->cancel();
            $this->fail('Cancellation should have been refused.');
        } catch (\RuntimeException $e) {
            $this->assertSame('accepted', $order->refresh()->orderStatus);
        }
    }

    /**
     * Payment verified means the seller has already started work. Cancelling
     * then would leave them out of pocket, which is the abuse the payment
     * gate exists to prevent.
     */
    public function test_an_order_with_verified_payment_cannot_be_cancelled(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'accepted');

        $payment = $order->payment()->create(['receiptPath' => 'receipts/proof.png']);
        $payment->paymentStatus = 'verified';
        $payment->save();

        $this->assertFalse($order->refresh()->canBeCancelled());

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/cancel")
            ->assertSessionHas('problem');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    /*
    |--------------------------------------------------------------------------
    | Confirming receipt
    |--------------------------------------------------------------------------
    */

    public function test_a_delivered_order_can_be_confirmed_received(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'delivered');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/received")
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('completed', $order->refresh()->orderStatus);
    }

    public function test_an_order_that_is_not_delivered_cannot_be_confirmed(): void
    {
        $arif  = $this->arif();
        $order = $this->orderFor($arif->student->buyer, 'pending');

        $this->actingAs($arif)
            ->post("/orders/{$order->orderID}/received")
            ->assertSessionHas('problem');

        $this->assertSame('pending', $order->refresh()->orderStatus);
    }

    /*
    |--------------------------------------------------------------------------
    | UC10 Place Order now lands here
    |--------------------------------------------------------------------------
    */

    public function test_placing_an_order_redirects_to_its_tracking_page(): void
    {
        $arif    = $this->arif();
        $item = $this->item();

        $response = $this->actingAs($arif)
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 2]);

        $order = Order::firstOrFail();

        $response->assertRedirect("/orders/{$order->orderID}");
    }
}
