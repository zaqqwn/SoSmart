<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UC07 Place Order, listing path.
 */
class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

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

        // A new order lands on its own tracking page, which UC09 owns.
        $response->assertRedirect("/orders/{$order->id}")
                 ->assertSessionHas('status');

        $this->assertSame($buyer->id, (int) $order->buyer_id);
        $this->assertSame($seller->id, (int) $order->seller_id);
        $this->assertSame($listing->id, (int) $order->listing_id);
        $this->assertNull($order->broadcast_id);
        $this->assertSame(20, (int) $order->quantity);
        $this->assertSame('pending', $order->status);
        $this->assertSame('Collect at Blok B after 4pm.', $order->notes);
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
            ->assertSessionHas('problem');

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
            ->assertSessionHas('problem');

        $this->assertSame(0, Order::count());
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
