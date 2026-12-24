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
 * UC19 View Incoming Order, UC20 Verify Incoming Order and UC22 Mark as
 * Delivered — the seller's side.
 */
class ManageIncomingOrderTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private User $danish;      // the seller

    private User $arif;        // the buyer

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);

        $this->danish = $this->sellerUser();
        $this->arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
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

        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    private function sellerUser(string $name = 'Danish Haikal', string $email = 'danish@student.uitm.edu.my', string $matric = '2021334455'): User
    {
        $user = $this->student($name, $email, $matric);
        $user->student->seller()->create(['qrCodePath' => 'qr/danish.png']);

        return $user->refresh();
    }

    private function item(Seller $seller): Item
    {
        return $seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
            'itemPriceUnit'  => 'per page',
        ]);
    }

    private function order(string $status = 'pending', ?Seller $seller = null, ?Buyer $buyer = null): Order
    {
        $seller ??= $this->danish->student->seller;
        $buyer  ??= $this->arif->student->buyer;

        $order = Order::fromItem($buyer, $this->item($seller), 20);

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

    public function test_the_list_shows_only_orders_placed_with_you(): void
    {
        $mei = $this->sellerUser('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $mine   = $this->order();
        $theirs = $this->order('pending', $mei->student->seller);

        $this->actingAs($this->danish)
            ->get('/selling/orders')
            ->assertOk()
            ->assertSee("/selling/orders/{$mine->orderID}\"", false)
            ->assertDontSee("/selling/orders/{$theirs->orderID}\"", false);
    }

    public function test_the_heading_counts_orders_waiting_on_the_seller(): void
    {
        $this->order('pending');
        $this->order('in_progress');
        $this->order('accepted');    // the buyer's move, not the seller's
        $this->order('delivered');   // the buyer's move too

        $this->actingAs($this->danish)
            ->get('/selling/orders')
            ->assertOk()
            ->assertSee('2 orders need something from you');
    }

    public function test_a_student_who_has_never_sold_sees_an_empty_list(): void
    {
        $this->actingAs($this->arif)
            ->get('/selling/orders')
            ->assertOk()
            ->assertSee('No orders here');
    }

    /*
    |--------------------------------------------------------------------------
    | Accept and decline
    |--------------------------------------------------------------------------
    */

    public function test_a_pending_order_can_be_accepted(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/accept")
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    public function test_a_pending_order_can_be_declined(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/decline")
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $order->refresh()->orderStatus);
    }

    /**
     * A seller may only decline before accepting. Once accepted the buyer may
     * already have paid, and a seller walking away then is deliberately out of
     * scope for this system.
     */
    public function test_an_accepted_order_can_no_longer_be_declined(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/decline")
            ->assertSessionHas('problem');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    public function test_an_order_cannot_be_accepted_twice(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/accept")
            ->assertSessionHas('problem');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    /*
    |--------------------------------------------------------------------------
    | Delivering
    |--------------------------------------------------------------------------
    */

    public function test_an_in_progress_order_can_be_marked_delivered(): void
    {
        $order = $this->order('in_progress');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/delivered")
            ->assertSessionHas('status');

        $order->refresh();

        $this->assertSame('delivered', $order->orderStatus);
        // transitionTo() stamps this, which is what the 60 minute job measures.
        $this->assertNotNull($order->orderDeliveredAt);
    }

    /**
     * Payment has to clear first: in_progress is reached by Payment::verify(),
     * never by a button on this screen.
     */
    /** Only the buyer completes an order, so the seller is not promised a deadline. */
    public function test_a_delivered_order_waits_for_the_buyer_however_long_it_takes(): void
    {
        $order = $this->order('in_progress');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/delivered")
            ->assertSessionHas('status', fn (string $message) => str_contains($message, 'can now confirm that the order was received.')
                && ! str_contains($message, 'automatically'));

        $this->travel(7)->days();
        $this->actingAs($this->danish)->get("/selling/orders/{$order->orderID}")->assertOk();

        $this->assertSame('delivered', $order->refresh()->orderStatus);
    }

    public function test_an_accepted_order_cannot_be_marked_delivered(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->danish)
            ->post("/selling/orders/{$order->orderID}/delivered")
            ->assertSessionHas('problem');

        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    /*
    |--------------------------------------------------------------------------
    | Which buttons appear
    |--------------------------------------------------------------------------
    */

    public function test_the_buttons_match_the_status(): void
    {
        $cases = [
            'pending'     => ['Accept this order', 'Mark as delivered'],
            'in_progress' => ['Mark as delivered', 'Accept this order'],
            'accepted'    => [null, 'Accept this order'],
            'completed'   => [null, 'Mark as delivered'],
        ];

        foreach ($cases as $status => [$shown, $hidden]) {
            $order = $this->order($status);

            $response = $this->actingAs($this->danish)
                ->get("/selling/orders/{$order->orderID}")
                ->assertOk();

            if ($shown !== null) {
                $response->assertSee($shown);
            }

            $response->assertDontSee($hidden);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Ownership
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_cannot_open_another_sellers_order(): void
    {
        $mei    = $this->sellerUser('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');
        $theirs = $this->order('pending', $mei->student->seller);

        $this->actingAs($this->danish)
            ->get("/selling/orders/{$theirs->orderID}")
            ->assertNotFound();
    }

    public function test_a_seller_cannot_act_on_another_sellers_order(): void
    {
        $mei    = $this->sellerUser('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');
        $theirs = $this->order('pending', $mei->student->seller);

        $this->actingAs($this->danish)->post("/selling/orders/{$theirs->orderID}/accept")->assertNotFound();
        $this->actingAs($this->danish)->post("/selling/orders/{$theirs->orderID}/decline")->assertNotFound();

        $this->assertSame('pending', $theirs->refresh()->orderStatus);
    }

    /** The buyer must not be able to accept their own order on the seller's behalf. */
    public function test_a_buyer_cannot_accept_the_order_they_placed(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->arif)
            ->post("/selling/orders/{$order->orderID}/accept")
            ->assertNotFound();

        $this->assertSame('pending', $order->refresh()->orderStatus);
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_login(): void
    {
        $this->get('/selling/orders')->assertRedirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | The two sides tell opposite stories
    |--------------------------------------------------------------------------
    */

    public function test_the_seller_and_buyer_pages_describe_the_same_order_differently(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->danish)
            ->get("/selling/orders/{$order->orderID}")
            ->assertSee('Your move.', false);

        $this->actingAs($this->arif)
            ->get("/orders/{$order->orderID}")
            ->assertSee('Waiting for Danish Haikal to accept');
    }
}
