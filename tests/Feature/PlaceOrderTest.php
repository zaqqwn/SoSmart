<?php

namespace Tests\Feature;

use App\Exceptions\ListingNotOrderable;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC10 Place Order, listing path.
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private const OWN_MESSAGE = 'This is your own listing, so you cannot order it.';
    private const WITHDRAWN_MESSAGE = 'That listing was withdrawn while you were ordering. Nothing has been charged.';
    private const SELLER_UNAVAILABLE_MESSAGE = 'This seller is not currently accepting orders.';

    private Category $printing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'name' => 'Printing', 'slug' => 'printing', 'icon' => 'print', 'type' => 'service',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'secret1234']);
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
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

    private function listing(Seller $seller, string $price = '0.10'): Listing
    {
        return $seller->listings()->create([
            'category_id' => $this->printing->id,
            'title'       => 'Cheap Printing',
            'description' => 'Black and white A4.',
            'price'       => $price,
            'price_unit'  => 'per page',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | The detail page
    |--------------------------------------------------------------------------
    */

    public function test_the_detail_page_shows_the_listing_and_its_seller(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);

        $this->actingAs($this->buyer())
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertSee('Black and white A4.')
            ->assertSee('Danish Haikal')
            ->assertSee('Place order');
    }

    public function test_the_detail_page_shows_named_options_and_from_price(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller, '10.00');
        $listing->options()->createMany([
            ['name' => 'UiTM to Merlimau', 'price' => '10.00'],
            ['name' => 'UiTM to Melaka Sentral', 'price' => '40.00'],
        ]);

        $this->actingAs($this->buyer())
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('From')
            ->assertSee('UiTM to Merlimau')
            ->assertSee('UiTM to Melaka Sentral')
            ->assertSee('name="listing_option_id"', false);
    }

    public function test_the_detail_page_shows_only_visible_seller_reviews(): void
    {
        $seller = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);
        $visibleBuyer = $this->buyer();
        $hiddenBuyer = $this->student(
            'Mei Ling',
            'meiling@student.uitm.edu.my',
            '2022556677'
        );

        $visibleOrder = Order::fromListing($visibleBuyer->student->buyer, $listing);
        $visibleOrder->status = 'completed';
        $visibleOrder->save();
        $visibleOrder->review()->create([
            'rating' => 5,
            'review_text' => '<script>alert("review")</script> Clear printing and ready on time.',
        ]);

        $hiddenOrder = Order::fromListing($hiddenBuyer->student->buyer, $listing);
        $hiddenOrder->status = 'completed';
        $hiddenOrder->save();
        $hiddenReview = $hiddenOrder->review()->create([
            'rating' => 1,
            'review_text' => 'This moderated text must stay hidden.',
        ]);
        $hiddenReview->removeByAdmin();

        $this->actingAs($visibleBuyer)
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('Seller reviews (1)')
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
        $listing = $this->listing($seller->student->seller);
        $buyer   = $this->buyer();

        foreach ([5, 4, 3] as $rating) {
            $order = Order::fromListing($buyer->student->buyer, $listing);
            $order->status = 'completed';
            $order->save();
            $order->review()->create([
                'rating'      => $rating,
                'review_text' => $rating === 3 ? 'Ready, but ten minutes late.' : null,
            ]);
        }

        $this->actingAs($buyer)
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('Seller reviews (3)')
            // 5 and 4 have no text: one line, averaging 4.5.
            ->assertSee('<strong>4.5</strong>', false)
            ->assertSee('from 2 ratings')
            ->assertDontSee('No written comment was added.')
            // The written review still gets its own card.
            ->assertSee('Ready, but ten minutes late.')
            ->assertSee('3 out of 5 stars')
            ->assertDontSee('5 out of 5 stars');
    }

    public function test_a_listing_that_does_not_exist_is_a_404(): void
    {
        $this->actingAs($this->buyer())
            ->get('/listings/999999')
            ->assertNotFound();
    }

    /**
     * A withdrawn listing is deliberately NOT a 404. The row still exists, and
     * a shared link should explain that the seller paused it.
     */
    public function test_a_withdrawn_listing_still_renders_but_offers_no_order_form(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        $listing->markUnavailable();

        $this->actingAs($this->buyer())
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertSee('paused this listing')
            ->assertDontSee('Place order');
    }

    public function test_a_seller_viewing_their_own_listing_gets_no_order_form(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);

        $this->actingAs($seller)
            ->get("/listings/{$listing->id}")
            ->assertOk()
            ->assertSee('This is your own listing')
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
        $listing = $this->listing($seller->student->seller);
        $buyer   = $this->buyer();

        $response = $this->actingAs($buyer)
            ->post("/listings/{$listing->id}/order", [
                'quantity' => 20,
                'notes'    => 'Collect at Blok B after 4pm.',
            ]);

        $order = Order::firstOrFail();

        // A new order lands on its own order page, which UC11 View Order owns.
        $response->assertRedirect("/orders/{$order->id}")
                 ->assertSessionHas('status');

        $this->assertSame($buyer->id, (int) $order->buyer_id);
        $this->assertSame($seller->id, (int) $order->seller_id);
        $this->assertSame($listing->id, (int) $order->listing_id);
        $this->assertNull($order->urgent_request_id);
        $this->assertSame(20, (int) $order->quantity);
        $this->assertSame('pending', $order->status);
        $this->assertSame('Collect at Blok B after 4pm.', $order->notes);
    }

    public function test_a_buyer_option_is_validated_and_snapshotted_with_its_database_price(): void
    {
        $seller = $this->sellerUser();
        $listing = $this->listing($seller->student->seller, '10.00');
        $options = $listing->options()->createMany([
            ['name' => 'UiTM to Merlimau', 'price' => '10.00'],
            ['name' => 'UiTM to Melaka Sentral', 'price' => '40.00'],
        ]);
        $buyer = $this->buyer();

        $this->actingAs($buyer)->post("/listings/{$listing->id}/order", [
            'listing_option_id' => $options[1]->id,
            'quantity' => 2,
            'agreed_price' => '1.00',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame('UiTM to Melaka Sentral', $order->selected_option);
        $this->assertSame('40.00', $order->agreed_price);
        $this->assertSame('80.00', $order->total());

        $options[1]->update(['name' => 'Renamed later', 'price' => '99.00']);
        $order->refresh();
        $this->assertSame('UiTM to Melaka Sentral', $order->selected_option);
        $this->assertSame('40.00', $order->agreed_price);

        $this->actingAs($buyer)->get("/orders/{$order->id}")
            ->assertOk()
            // The snapshotted choice, not the renamed option, is what the page shows.
            ->assertSee('UiTM to Melaka Sentral')
            ->assertDontSee('Renamed later');
    }

    public function test_an_option_is_required_and_must_belong_to_the_ordered_listing(): void
    {
        $seller = $this->sellerUser();
        $listing = $this->listing($seller->student->seller, '10.00');
        $listing->options()->createMany([
            ['name' => 'Route A', 'price' => '10.00'],
            ['name' => 'Route B', 'price' => '20.00'],
        ]);
        $otherListing = $this->listing($seller->student->seller, '5.00');
        $otherOption = $otherListing->options()->create(['name' => 'Other route', 'price' => '5.00']);
        $buyer = $this->buyer();

        $this->actingAs($buyer)
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertSessionHasErrors('listing_option_id');

        $this->actingAs($buyer)->post("/listings/{$listing->id}/order", [
            'quantity' => 1,
            'listing_option_id' => $otherOption->id,
        ])->assertSessionHasErrors('listing_option_id');

        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * The single most important test here. agreed_price is never accepted from
     * the request, so a tampered form cannot set its own price.
     */
    public function test_a_price_posted_in_the_request_is_ignored(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller, '65.00');

        $this->actingAs($this->buyer())
            ->post("/listings/{$listing->id}/order", [
                'quantity'     => 1,
                'agreed_price' => '1.00',   // a hand-edited form
                'seller_id'    => 999,      // and a hand-edited seller
            ])
            ->assertRedirect();

        $order = Order::firstOrFail();

        $this->assertSame('65.00', $order->agreed_price);
        $this->assertSame($seller->id, (int) $order->seller_id);
    }

    public function test_the_quantity_must_be_a_whole_number_of_at_least_one(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        $buyer   = $this->buyer();

        foreach ([0, -3, 1000] as $bad) {
            $this->actingAs($buyer)
                ->post("/listings/{$listing->id}/order", ['quantity' => $bad])
                ->assertSessionHasErrors('quantity');
        }

        $this->assertSame(0, Order::count());
    }

    public function test_a_seller_cannot_order_their_own_listing(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);

        $this->actingAs($seller)
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::OWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /**
     * Covers the gap between rendering the form and submitting it: the seller
     * may withdraw the listing in between.
     */
    public function test_a_listing_withdrawn_after_the_page_loaded_cannot_be_ordered(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        $buyer   = $this->buyer();

        // The buyer has the form open, then the seller pauses the listing.
        $listing->markUnavailable();

        $this->actingAs($buyer)
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /** Admin removal is the listing's problem, so it must not blame the seller. */
    public function test_a_listing_removed_by_an_admin_is_reported_as_withdrawn(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        $listing->removeByAdmin();

        $this->actingAs($this->buyer())
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /** A seller's Delete while the form is open is explained, never a bare 404. */
    public function test_a_listing_deleted_after_the_page_loaded_is_reported_as_withdrawn(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        $listing->delete();

        $this->actingAs($this->buyer())
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::WITHDRAWN_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    public function test_a_suspended_seller_cannot_receive_an_order(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);
        $seller->account_status = 'suspended';
        $seller->save();

        $this->actingAs($this->buyer())
            ->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', self::SELLER_UNAVAILABLE_MESSAGE);

        $this->assertSame(0, Order::count());
    }

    /*
    |--------------------------------------------------------------------------
    | The lock step decides (Order::fromListing)
    |--------------------------------------------------------------------------
    | Each test hands fromListing() a listing object loaded while everything was
    | still fine, then changes the row through a separate copy, the way another
    | request would. The rules must be read from the locked row, not from the
    | stale object the caller is holding.
    */

    public function test_the_lock_step_refuses_a_listing_paused_after_it_was_loaded(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        Listing::findOrFail($listing->id)->markUnavailable();

        $this->assertRefused(Listing::REFUSED_WITHDRAWN, fn () => Order::fromListing($this->buyer()->student->buyer, $listing));
    }

    public function test_the_lock_step_refuses_a_listing_removed_by_an_admin_after_it_was_loaded(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        Listing::findOrFail($listing->id)->removeByAdmin();

        $this->assertRefused(Listing::REFUSED_WITHDRAWN, fn () => Order::fromListing($this->buyer()->student->buyer, $listing));
    }

    public function test_the_lock_step_refuses_a_listing_deleted_after_it_was_loaded(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);
        Listing::findOrFail($listing->id)->delete();

        $this->assertRefused(Listing::REFUSED_WITHDRAWN, fn () => Order::fromListing($this->buyer()->student->buyer, $listing));
    }

    public function test_the_lock_step_refuses_a_seller_suspended_after_the_listing_was_loaded(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);
        $listing->load('seller.user');
        User::findOrFail($seller->id)->forceFill(['account_status' => 'suspended'])->save();

        $this->assertRefused(Listing::REFUSED_SELLER_UNAVAILABLE, fn () => Order::fromListing($this->buyer()->student->buyer, $listing));
    }

    /** Callers other than the controller (seeder, tests) cannot skip the rule either. */
    public function test_the_lock_step_refuses_a_seller_buying_their_own_listing(): void
    {
        $seller  = $this->sellerUser();
        $listing = $this->listing($seller->student->seller);

        $this->assertRefused(Listing::REFUSED_OWN, fn () => Order::fromListing($seller->student->buyer, $listing));
    }

    public function test_the_refusal_reason_is_shared_with_the_listing_page(): void
    {
        $seller  = $this->sellerUser();
        // refresh(): availability and moderation status are database defaults.
        $listing = $this->listing($seller->student->seller)->refresh();
        $buyer   = $this->buyer();

        $this->assertNull($listing->orderRefusalFor($buyer->id));
        $this->assertSame(Listing::REFUSED_OWN, $listing->orderRefusalFor($seller->id));

        $listing->markUnavailable();
        $this->assertSame(Listing::REFUSED_WITHDRAWN, $listing->orderRefusalFor($buyer->id));
        // A visitor who is not logged in gets the listing's own answer.
        $this->assertSame(Listing::REFUSED_WITHDRAWN, $listing->orderRefusalFor(null));
    }

    private function assertRefused(string $reason, callable $placeOrder): void
    {
        try {
            $placeOrder();
        } catch (ListingNotOrderable $refusal) {
            $this->assertSame($reason, $refusal->reason);
            $this->assertSame(0, Order::count());

            return;
        }

        $this->fail('The order was placed, but it should have been refused.');
    }

    public function test_a_visitor_who_is_not_logged_in_cannot_order(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller);

        $this->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect('/login');

        $this->assertSame(0, Order::count());
    }

    public function test_the_order_total_is_quantity_times_the_listing_price(): void
    {
        $listing = $this->listing($this->sellerUser()->student->seller, '0.10');

        $this->actingAs($this->buyer())
            ->post("/listings/{$listing->id}/order", ['quantity' => 35]);

        // bcmul, not floating point: 0.10 * 35 must be exactly 3.50.
        $this->assertSame('3.50', Order::firstOrFail()->total());
    }
}
