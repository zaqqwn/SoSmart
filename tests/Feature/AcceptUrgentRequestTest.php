<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** UC19 View Available Request and UC20 Accept Request (first seller wins). */
class AcceptUrgentRequestTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private Category $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'name' => 'Printing', 'slug' => 'printing', 'icon' => 'print', 'type' => 'service',
        ]);
        $this->transport = Category::create([
            'name' => 'Transport', 'slug' => 'transport', 'icon' => 'car', 'type' => 'service',
        ]);
    }

    // --- FIXTURES ---
    private function student(
        string $name,
        string $matric,
        bool $buyer = true,
        bool $seller = false,
        bool $available = true
    ): User {
        $email = strtolower(str_replace(' ', '', $name)).'@student.uitm.edu.my';
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password123']);
        $user->account_status = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
        if ($buyer) {
            $student->buyer()->create([]);
        }
        if ($seller) {
            $student->seller()->create(['is_available' => $available]);
        }

        return $user->refresh();
    }

    private function listing(User $seller, Category $category, string $status = 'available'): Listing
    {
        return $seller->student->seller->listings()->create([
            'category_id'         => $category->id,
            'title'               => $category->name.' help',
            'description'         => 'Available around campus.',
            'price'               => '5.00',
            'availability_status' => $status,
        ]);
    }

    private function urgentRequest(
        User $buyer,
        ?Category $category = null,
        string $description = 'Need urgent help',
        string $price = '5.00'
    ): UrgentRequest {
        return UrgentRequest::raise($buyer->student->buyer, ($category ?? $this->printing)->id, $price, $description);
    }

    // --- ACCESS AND MATCHING ---
    public function test_a_guest_is_sent_to_login(): void
    {
        $this->get('/urgent-requests/available')->assertRedirect('/login');
        $this->post('/urgent-requests/1/accept')->assertRedirect('/login');
    }

    public function test_a_student_without_a_seller_profile_cannot_accept(): void
    {
        $buyerOnly = $this->student('Buyer Only', '2021000001');

        $this->actingAs($buyerOnly)->get('/urgent-requests/available')->assertForbidden();
        $this->actingAs($buyerOnly)->post('/urgent-requests/1/accept')->assertForbidden();
    }

    public function test_the_offer_routes_are_gone(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);

        $this->actingAs($seller)->get('/urgent-requests/1/respond')->assertNotFound();
        $this->actingAs($seller)->post('/urgent-requests/1/respond')->assertNotFound();
        $this->assertFalse(Schema::hasTable('broadcast_responses'));
    }

    public function test_available_feed_shows_only_live_matching_requests_with_the_buyers_price(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->listing($seller, $this->printing);

        $buyer = $this->student('Arif Iskandar', '2021000002');
        $matching = $this->urgentRequest($buyer, $this->printing, 'Print my report', '6.50');
        $this->urgentRequest($buyer, $this->transport, 'Drive me to KTM');

        $expired = $this->urgentRequest($buyer, $this->printing, 'Expired printing');
        $expired->forceFill(['expires_at' => now()->subMinute()])->save();

        $taken = $this->urgentRequest($buyer, $this->printing, 'Taken printing');
        $taken->close();

        $own = $this->urgentRequest($seller, $this->printing, 'My own request');

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('Print my report')
            ->assertSee('Buyer pays')
            ->assertSee('RM6.50')
            ->assertSee('Accept for RM6.50?')
            ->assertSee(route('urgent-requests.accept', $matching), false)
            ->assertDontSee('Drive me to KTM')
            ->assertDontSee('Expired printing')
            ->assertDontSee('Taken printing')
            ->assertDontSee('My own request')
            ->assertDontSee(route('urgent-requests.accept', $own), false);
    }

    public function test_an_opted_out_seller_sees_the_explanation_and_cannot_accept_directly(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true, available: false);
        $this->listing($seller, $this->printing);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('Urgent work is turned off');

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->id}/accept")->assertNotFound();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_own_wrong_category_and_paused_listing_requests_are_not_found(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->listing($seller, $this->printing);
        $this->listing($seller, $this->transport, 'unavailable');
        $buyer = $this->student('Arif Iskandar', '2021000002');

        $own = $this->urgentRequest($seller, $this->printing);
        $pausedCategory = $this->urgentRequest($buyer, $this->transport);

        foreach ([$own, $pausedCategory] as $blocked) {
            $this->actingAs($seller)->post("/urgent-requests/{$blocked->id}/accept")->assertNotFound();
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $own->fresh()->status);
    }

    // --- ACCEPTING ---
    public function test_accepting_creates_the_order_at_the_buyers_price_and_closes_the_request(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $other = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->listing($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer, price: '7.50');

        $response = $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->id}/accept", [
            // None of these client-controlled values belongs to UC20.
            'agreed_price' => '0.01',
            'quantity'     => 99,
            'seller_id'    => $other->id,
            'status'       => 'completed',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('selling.orders.show', $order))
            ->assertSessionHas('status', 'Request accepted. Wait for the buyer to pay RM7.50.');

        $this->assertSame($buyer->id, $order->buyer_id);
        $this->assertSame($seller->id, $order->seller_id);
        $this->assertNull($order->listing_id);
        $this->assertSame($urgentRequest->id, $order->urgent_request_id);
        $this->assertSame(1, $order->quantity);
        $this->assertSame('7.50', $order->agreed_price);
        $this->assertSame('accepted', $order->status);
        $this->assertSame('closed', $urgentRequest->fresh()->status);
    }

    public function test_the_buyer_sees_who_accepted_and_a_link_to_the_order(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->id}")
            ->assertOk()
            ->assertSee('Waiting for a seller to accept')
            ->assertSee('you pay RM5.00');

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->id}/accept");
        $order = Order::firstOrFail();

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->id}")
            ->assertOk()
            ->assertSee('Aina Sofea accepted')
            ->assertSee('Order #'.$order->id.' for RM5.00')
            ->assertSee(route('orders.show', $order), false);

        $this->actingAs($buyer)->get('/urgent-requests?filter=closed')
            ->assertOk()
            ->assertSee('Accepted by Aina Sofea');
    }

    public function test_the_second_seller_is_told_the_request_was_taken(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->listing($aina, $this->printing);
        $this->listing($danish, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($aina)->post("/urgent-requests/{$urgentRequest->id}/accept")->assertRedirect();

        $this->actingAs($danish)->post("/urgent-requests/{$urgentRequest->id}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', 'Another seller has already accepted this request.');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame($aina->id, Order::firstOrFail()->seller_id);
    }

    public function test_an_expired_request_cannot_be_accepted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);
        $urgentRequest->forceFill(['expires_at' => now()->subSecond()])->save();

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->id}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', 'This request has expired.');

        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->id}")
            ->assertOk()
            ->assertSee('No seller accepted in time');
    }

    /** The lock is the main guard; the UNIQUE index is the database backstop. */
    public function test_the_database_refuses_a_second_order_for_the_same_request(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $urgentRequest = $this->urgentRequest($buyer);
        Order::fromUrgentRequest($urgentRequest, $aina->student->seller);

        $this->expectException(QueryException::class);
        Order::fromUrgentRequest($urgentRequest, $danish->student->seller);
    }

    public function test_the_accepting_seller_finds_the_order_in_incoming_orders(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->id}/accept");
        $order = Order::firstOrFail();

        $this->actingAs($seller)->get('/selling/orders')
            ->assertOk()
            ->assertSee(route('selling.orders.show', $order), false);
    }

    public function test_navigation_count_is_for_open_matching_live_requests(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $first = $this->urgentRequest($buyer, $this->printing, 'First matching job');
        $this->urgentRequest($buyer, $this->printing, 'Second matching job');
        $this->urgentRequest($buyer, $this->transport, 'Not a matching job');

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('aria-label="2 open matching urgent requests"', false);

        $this->actingAs($seller)->post("/urgent-requests/{$first->id}/accept");

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('aria-label="1 open matching urgent request"', false)
            ->assertDontSee('First matching job');
    }

    public function test_malformed_identifier_is_not_found(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);

        $this->actingAs($seller)->post('/urgent-requests/not-a-number/accept')->assertNotFound();
    }
}
