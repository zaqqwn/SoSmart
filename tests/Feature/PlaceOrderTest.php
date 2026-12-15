<?php

namespace Tests\Feature;

use App\Exceptions\ItemNotOrderable;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC10 Place Order, item path.
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private const OWN_MESSAGE = 'This is your own item, so you cannot order it.';
    private const WITHDRAWN_MESSAGE = 'That item was withdrawn while you were ordering. Nothing has been charged.';
    private const SELLER_UNAVAILABLE_MESSAGE = 'This seller is not currently accepting orders.';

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

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);

        return $user;
    }

    private function sellerUser(): User
    {
        $user = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');
        $user->student->seller()->create([]);

        return $user->refresh();
    }

    private function buyer(): User
    {
        return $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
    }

    private function item(Seller $seller, string $price = '0.10'): Item
    {
        return $seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => $price,
            'itemPriceUnit'  => 'per page',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | The detail page
    |--------------------------------------------------------------------------
    */

    public function test_the_detail_page_shows_the_item_and_its_seller(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);

        $this->actingAs($this->buyer())
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertSee('Black and white A4.')
            ->assertSee('Danish Haikal')
            ->assertSee('Place order');
    }

    public function test_the_detail_page_shows_named_options_and_from_price(): void
    {
        $item = $this->item($this->sellerUser()->student->seller, '10.00');
        $item->options()->createMany([
            ['optionName' => 'UiTM to Merlimau', 'optionPrice' => '10.00'],
            ['optionName' => 'UiTM to Melaka Sentral', 'optionPrice' => '40.00'],
        ]);

        $this->actingAs($this->buyer())
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('From')
            ->assertSee('UiTM to Merlimau')
            ->assertSee('UiTM to Melaka Sentral')
            ->assertSee('name="itemOptionID"', false);
    }

    public function test_the_detail_page_shows_only_visible_seller_reviews(): void
    {
        $seller = $this->sellerUser();
        $item = $this->item($seller->student->seller);
        $visibleBuyer = $this->buyer();
        $hiddenBuyer = $this->student(
            'Mei Ling',
            'meiling@student.uitm.edu.my',
            '2022556677'
        );

        $visibleOrder = Order::fromItem($visibleBuyer->student->buyer, $item);
        $visibleOrder->orderStatus = 'completed';
        $visibleOrder->save();
        $visibleOrder->review()->create([
            'reviewRating' => 5,
            'reviewDesc' => '<script>alert("review")</script> Clear printing and ready on time.',
        ]);

        $hiddenOrder = Order::fromItem($hiddenBuyer->student->buyer, $item);
        $hiddenOrder->orderStatus = 'completed';
        $hiddenOrder->save();
        $hiddenReview = $hiddenOrder->review()->create([
            'reviewRating' => 1,
            'reviewDesc' => 'This moderated text must stay hidden.',
        ]);
        $hiddenReview->removeByAdmin();

        $this->actingAs($visibleBuyer)
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('Reviews of this item (1)')
            ->assertSee('Arif Iskandar')
            ->assertSee('Clear printing and ready on time.')
            ->assertSee('&lt;script&gt;alert(&quot;review&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("review")</script>', false)
            ->assertSee('5 out of 5 stars')
            ->assertDontSee('This moderated text must stay hidden.')
            ->assertDontSee('Mei Ling');
    }

    public function test_star_only_ratings_are_summed_up_in_one_line_not_one_card_each(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);
        $buyer   = $this->buyer();

        foreach ([5, 4, 3] as $rating) {
            $order = Order::fromItem($buyer->student->buyer, $item);
            $order->orderStatus = 'completed';
            $order->save();
            $order->review()->create([
                'reviewRating'      => $rating,
                'reviewDesc' => $rating === 3 ? 'Ready, but ten minutes late.' : null,
            ]);
        }

        $this->actingAs($buyer)
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('Reviews of this item (3)')
            // 5 and 4 have no text: one line, averaging 4.5.
            ->assertSee('<strong>4.5</strong>', false)
            ->assertSee('from 2 ratings')
            ->assertDontSee('No written comment was added.')
            // The written review still gets its own card.
            ->assertSee('Ready, but ten minutes late.')
            ->assertSee('3 out of 5 stars')
            ->assertDontSee('5 out of 5 stars');
    }

    /**
     * 15 Dec 2026: an item page shows only that item's reviews. A review of
     * the same seller's other item never appears under it.
     */
    public function test_an_item_page_shows_only_reviews_of_that_item(): void
    {
        $seller  = $this->sellerUser();
        $ride    = $this->item($seller->student->seller, '90.00');
        $ride->update(['itemTitle' => 'Weekend Airport Run']);
        $nasi    = $this->item($seller->student->seller, '3.50');
        $nasi->update(['itemTitle' => 'Nasi Lemak Bungkus']);
        $buyer   = $this->buyer();

        $order = Order::fromItem($buyer->student->buyer, $nasi);
        $order->orderStatus = 'completed';
        $order->save();
        $order->review()->create(['reviewRating' => 5, 'reviewDesc' => 'Best breakfast in Jasin.']);

        $this->actingAs($buyer)
            ->get("/items/{$ride->itemID}")
            ->assertOk()
            ->assertSee('Reviews of this item (0)')
            // The badge under the title is the item's own, not the seller's.
            ->assertSee('No reviews yet')
            ->assertSee('No reviews for this item yet')
            ->assertDontSee('Best breakfast in Jasin.');

        $this->actingAs($buyer)
            ->get("/items/{$nasi->itemID}")
            ->assertOk()
            ->assertSee('Reviews of this item (1)')
            ->assertSee('Best breakfast in Jasin.');
    }

    public function test_a_item_that_does_not_exist_is_a_404(): void
    {
        $this->actingAs($this->buyer())
            ->get('/items/999999')
            ->assertNotFound();
    }

    /**
     * A withdrawn item is deliberately NOT a 404. The row still exists, and
     * a shared link should explain that the seller paused it.
     */
    public function test_a_withdrawn_item_still_renders_but_offers_no_order_form(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $item->markUnavailable();

        $this->actingAs($this->buyer())
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertSee('paused this item')
            ->assertDontSee('Place order');
    }

    public function test_a_seller_viewing_their_own_item_gets_no_order_form(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);

        $this->actingAs($seller)
            ->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('This is your own item')
            ->assertDontSee('Place order');
    }

    /*
    |--------------------------------------------------------------------------
    | Placing the order
    |--------------------------------------------------------------------------
    */

    public function test_a_buyer_can_place_an_order(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);
        $buyer   = $this->buyer();

        $response = $this->actingAs($buyer)
            ->post("/items/{$item->itemID}/order", [
                'orderQuantity' => 20,
                'orderNotes'    => 'Collect at Blok B after 4pm.',
            ]);

        $order = Order::firstOrFail();

        // A new order lands on its own order page, which UC11 View Order owns.
        $response->assertRedirect("/orders/{$order->orderID}")
                 ->assertSessionHas('status');

        $this->assertSame($buyer->userID, (int) $order->buyerID);
        $this->assertSame($seller->userID, (int) $order->sellerID);
        $this->assertSame($item->itemID, (int) $order->itemID);
        $this->assertNull($order->urgentReqID);
        $this->assertSame(20, (int) $order->orderQuantity);
        $this->assertSame('pending', $order->orderStatus);
        $this->assertSame('Collect at Blok B after 4pm.', $order->orderNotes);
    }

    public function test_a_buyer_option_is_validated_and_snapshotted_with_its_database_price(): void
    {
        $seller = $this->sellerUser();
        $item = $this->item($seller->student->seller, '10.00');
        $options = $item->options()->createMany([
            ['optionName' => 'UiTM to Merlimau', 'optionPrice' => '10.00'],
            ['optionName' => 'UiTM to Melaka Sentral', 'optionPrice' => '40.00'],
        ]);
        $buyer = $this->buyer();

        $this->actingAs($buyer)->post("/items/{$item->itemID}/order", [
            'itemOptionID' => $options[1]->itemOptionID,
            'orderQuantity' => 2,
            'agreedPrice' => '1.00',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('UiTM to Melaka Sentral', $order->selectedOption);
        $this->assertSame('40.00', $order->agreedPrice);
        $this->assertSame('80.00', $order->total());

        $options[1]->update(['optionName' => 'Renamed later', 'optionPrice' => '99.00']);
        $order->refresh();
        $this->assertSame('UiTM to Melaka Sentral', $order->selectedOption);
        $this->assertSame('40.00', $order->agreedPrice);

        $this->actingAs($buyer)->get("/orders/{$order->orderID}")
            ->assertOk()
            // The snapshotted choice, not the renamed option, is what the page shows.
            ->assertSee('UiTM to Melaka Sentral')
            ->assertDontSee('Renamed later');
    }

    public function test_an_option_is_required_and_must_belong_to_the_ordered_item(): void
    {
        $seller = $this->sellerUser();
        $item = $this->item($seller->student->seller, '10.00');
        $item->options()->createMany([
            ['optionName' => 'Route A', 'optionPrice' => '10.00'],
            ['optionName' => 'Route B', 'optionPrice' => '20.00'],
        ]);
        $otherItem = $this->item($seller->student->seller, '5.00');
        $otherOption = $otherItem->options()->create(['optionName' => 'Other route', 'optionPrice' => '5.00']);
        $buyer = $this->buyer();

        $this->actingAs($buyer)
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertSessionHasErrors('itemOptionID');

        $this->actingAs($buyer)->post("/items/{$item->itemID}/order", [
            'orderQuantity' => 1,
            'itemOptionID' => $otherOption->itemOptionID,
        ])->assertSessionHasErrors('itemOptionID');

        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * The single most important test here. agreedPrice is never accepted from
     * the request, so a tampered form cannot set its own price.
     */
    public function test_a_price_posted_in_the_request_is_ignored(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller, '65.00');

        $this->actingAs($this->buyer())
            ->post("/items/{$item->itemID}/order", [
                'orderQuantity'     => 1,
                'agreedPrice' => '1.00',   // a hand-edited form
                'sellerID'    => 999,      // and a hand-edited seller
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertSame('65.00', $order->agreedPrice);
        $this->assertSame($seller->userID, (int) $order->sellerID);
    }

    public function test_the_quantity_must_be_a_whole_number_of_at_least_one(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $buyer   = $this->buyer();

        foreach ([0, -3, 1000] as $bad) {
            $this->actingAs($buyer)
                ->post("/items/{$item->itemID}/order", ['orderQuantity' => $bad])
                ->assertSessionHasErrors('orderQuantity');
        }

        $this->assertSame(0, Order::count());
    }

    public function test_a_seller_cannot_order_their_own_item(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);

        $this->actingAs($seller)
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::OWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /**
     * Covers the gap between rendering the form and submitting it: the seller
     * may withdraw the item in between.
     */
    public function test_a_item_withdrawn_after_the_page_loaded_cannot_be_ordered(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $buyer   = $this->buyer();

        // The buyer has the form open, then the seller pauses the item.
        $item->markUnavailable();

        $this->actingAs($buyer)
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /** Admin removal is the item's problem, so it must not blame the seller. */
    public function test_a_item_removed_by_an_admin_is_reported_as_withdrawn(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $item->removeByAdmin();

        $this->actingAs($this->buyer())
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /** A seller's Delete while the form is open is explained, never a bare 404. */
    public function test_a_item_deleted_after_the_page_loaded_is_reported_as_withdrawn(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $item->delete();

        $this->actingAs($this->buyer())
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    public function test_a_suspended_seller_cannot_receive_an_order(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);
        $seller->accountStatus = 'suspended';
        $seller->save();

        $this->actingAs($this->buyer())
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::SELLER_UNAVAILABLE_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /*
    |--------------------------------------------------------------------------
    | The lock step decides (Order::fromItem)
    |--------------------------------------------------------------------------
    | Each test hands fromItem() an item object loaded while everything was
    | still fine, then changes the row through a separate copy, the way another
    | request would. The rules must be read from the locked row, not from the
    | stale object the caller is holding.
    */

    public function test_the_lock_step_refuses_a_item_paused_after_it_was_loaded(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        Item::findOrFail($item->itemID)->markUnavailable();

        $this->assertRefused(Item::REFUSED_WITHDRAWN, fn () => Order::fromItem($this->buyer()->student->buyer, $item));
    }

    public function test_the_lock_step_refuses_a_item_removed_by_an_admin_after_it_was_loaded(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        Item::findOrFail($item->itemID)->removeByAdmin();

        $this->assertRefused(Item::REFUSED_WITHDRAWN, fn () => Order::fromItem($this->buyer()->student->buyer, $item));
    }

    public function test_the_lock_step_refuses_a_item_deleted_after_it_was_loaded(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        Item::findOrFail($item->itemID)->delete();

        $this->assertRefused(Item::REFUSED_WITHDRAWN, fn () => Order::fromItem($this->buyer()->student->buyer, $item));
    }

    public function test_the_lock_step_refuses_a_seller_suspended_after_the_item_was_loaded(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);
        $item->load('seller.user');
        User::findOrFail($seller->userID)->forceFill(['accountStatus' => 'suspended'])->save();

        $this->assertRefused(Item::REFUSED_SELLER_UNAVAILABLE, fn () => Order::fromItem($this->buyer()->student->buyer, $item));
    }

    /**
     * An administrator may suspend only a student with no open order, so an
     * order must not appear for a buyer suspended while checkout was in
     * flight. The locked account row is checked, not the caller's copy.
     */
    public function test_the_lock_step_refuses_a_buyer_suspended_while_ordering(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);
        $buyer   = $this->buyer();
        $buyer->student->buyer->load('student.user');
        User::findOrFail($buyer->userID)->forceFill(['accountStatus' => 'suspended'])->save();

        $this->assertRefused(Item::REFUSED_BUYER_INACTIVE, fn () => Order::fromItem($buyer->student->buyer, $item));
        $this->assertDatabaseCount('orders', 0);
    }

    /** Callers other than the controller (seeder, tests) cannot skip the rule either. */
    public function test_the_lock_step_refuses_a_seller_buying_their_own_item(): void
    {
        $seller  = $this->sellerUser();
        $item = $this->item($seller->student->seller);

        $this->assertRefused(Item::REFUSED_OWN, fn () => Order::fromItem($seller->student->buyer, $item));
    }

    public function test_the_refusal_reason_is_shared_with_the_item_page(): void
    {
        $seller  = $this->sellerUser();
        // refresh(): availability and moderation status are database defaults.
        $item = $this->item($seller->student->seller)->refresh();
        $buyer   = $this->buyer();

        $this->assertNull($item->orderRefusalFor($buyer->userID));
        $this->assertSame(Item::REFUSED_OWN, $item->orderRefusalFor($seller->userID));

        $item->markUnavailable();
        $this->assertSame(Item::REFUSED_WITHDRAWN, $item->orderRefusalFor($buyer->userID));
        // A visitor who is not logged in gets the item's own answer.
        $this->assertSame(Item::REFUSED_WITHDRAWN, $item->orderRefusalFor(null));
    }

    private function assertRefused(string $reason, callable $placeOrder): void
    {
        try {
            $placeOrder();
        } catch (ItemNotOrderable $refusal) {
            $this->assertSame($reason, $refusal->reason);
            $this->assertSame(0, Order::count());

            return;
        }

        $this->fail('The order was placed, but it should have been refused.');
    }

    public function test_a_visitor_who_is_not_logged_in_cannot_order(): void
    {
        $item = $this->item($this->sellerUser()->student->seller);

        $this->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect('/login');

        $this->assertSame(0, Order::count());
    }

    public function test_the_order_total_is_quantity_times_the_item_price(): void
    {
        $item = $this->item($this->sellerUser()->student->seller, '0.10');

        $this->actingAs($this->buyer())
            ->post("/items/{$item->itemID}/order", ['orderQuantity' => 35]);

        // bcmul, not floating point: 0.10 * 35 must be exactly 3.50.
        $this->assertSame('3.50', Order::firstOrFail()->total());
    }
}
