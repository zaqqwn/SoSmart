<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Enums\UrgentRequestStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** UC23 View Available Request and UC24 Accept Request (first seller wins). */
class AcceptUrgentRequestTest extends TestCase
{
    use RefreshDatabase;

    private const NO_LONGER_MATCHES = 'You can no longer accept this request. You need urgent requests turned on and an available item in this category.';

    private Category $printing;

    private Category $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
        $this->transport = Category::create([
            'categoryName' => 'Transport', 'categorySlug' => 'transport', 'categoryIcon' => 'car', 'categoryType' => 'service',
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
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'password123']);
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        if ($buyer) {
            $student->buyer()->create([]);
        }
        if ($seller) {
            $student->seller()->create(['isAvailable' => $available]);
        }

        return $user->refresh();
    }

    private function item(User $seller, Category $category, string $status = 'available'): Item
    {
        return $seller->student->seller->items()->create([
            'categoryID'         => $category->categoryID,
            'itemTitle'               => $category->categoryName.' help',
            'itemDesc'         => 'Available around campus.',
            'itemPrice'               => '5.00',
            'availabilityStatus' => $status,
        ]);
    }

    private function urgentRequest(
        User $buyer,
        ?Category $category = null,
        string $description = 'Need urgent help',
        string $price = '5.00'
    ): UrgentRequest {
        return UrgentRequest::raise($buyer->student->buyer, ($category ?? $this->printing)->categoryID, $price, $description);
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
        $this->item($seller, $this->printing);

        $buyer = $this->student('Arif Iskandar', '2021000002');
        $matching = $this->urgentRequest($buyer, $this->printing, 'Print my report', '6.50');
        $this->urgentRequest($buyer, $this->transport, 'Drive me to KTM');

        $expired = $this->urgentRequest($buyer, $this->printing, 'Expired printing');
        $expired->forceFill(['urgentReqExpiresAt' => now()->subMinute()])->save();

        $taken = $this->urgentRequest($buyer, $this->printing, 'Taken printing');
        $taken->markAccepted();

        $own = $this->urgentRequest($seller, $this->printing, 'My own request');

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('Print my report')
            ->assertSee('Buyer pays')
            ->assertSee('RM6.50')
            ->assertSee('Accept for RM6.50?')
            ->assertSee(route('urgent-requests.accept', $matching), false)
            // Each live card drains a time bar; Accept buzzes the phone (urgent-request-live.js).
            ->assertSee('class="time-bar"', false)
            ->assertSee('data-accept-request', false)
            ->assertSee('js/urgent-request-live.js', false)
            ->assertDontSee('Drive me to KTM')
            ->assertDontSee('Expired printing')
            ->assertDontSee('Taken printing')
            ->assertDontSee('My own request')
            ->assertDontSee(route('urgent-requests.accept', $own), false);
    }

    public function test_an_opted_out_seller_sees_the_explanation_and_cannot_accept_directly(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true, available: false);
        $this->item($seller, $this->printing);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('Urgent work is turned off');

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', self::NO_LONGER_MATCHES);
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $urgentRequest->fresh()->urgentReqStatus);
    }

    /** Own requests and unknown identifiers stay a 404: nothing to explain. */
    public function test_own_and_unknown_requests_are_not_found(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->item($seller, $this->printing);

        $own = $this->urgentRequest($seller, $this->printing);

        $this->actingAs($seller)->post("/urgent-requests/{$own->urgentReqID}/accept")->assertNotFound();
        $this->actingAs($seller)->post('/urgent-requests/999999/accept')->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $own->fresh()->urgentReqStatus);
    }

    /**
     * The open-tab case: the seller saw the request while matching, then paused
     * their only item in that category, then tapped Accept.
     */
    public function test_a_seller_who_stopped_matching_after_the_page_loaded_is_told_why(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $item = $this->item($seller, $this->printing);
        $this->item($seller, $this->transport, 'unavailable');
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $urgentRequest = $this->urgentRequest($buyer, $this->printing, 'Print my report');
        $pausedCategory = $this->urgentRequest($buyer, $this->transport);

        $this->actingAs($seller)->get('/urgent-requests/available')->assertSee('Print my report');
        $item->markUnavailable();

        foreach ([$urgentRequest, $pausedCategory] as $noLongerMatching) {
            $this->actingAs($seller)->post("/urgent-requests/{$noLongerMatching->urgentReqID}/accept")
                ->assertRedirect(route('urgent-requests.available'))
                ->assertSessionHas('problem', self::NO_LONGER_MATCHES);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $urgentRequest->fresh()->urgentReqStatus);
    }

    // --- ONE MATCHING RULE ---

    /**
     * The feed (requests for a seller), targeting (sellers for a request, used
     * for the posted count and phone alerts) and acceptBy() (one seller, one
     * request) are three ways into the same rule. They must always agree.
     */
    public function test_feed_targeting_and_accept_agree_on_who_matches(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $urgentRequest = $this->urgentRequest($buyer, $this->printing);

        $cases = [
            'eligible'       => [true, fn (User $s) => $this->item($s, $this->printing)],
            'opted out'      => [false, function (User $s) {
                $this->item($s, $this->printing);
                $s->student->seller->update(['isAvailable' => false]);
            }],
            'no item'     => [false, fn (User $s) => null],
            'other category' => [false, fn (User $s) => $this->item($s, $this->transport)],
            'paused'         => [false, fn (User $s) => $this->item($s, $this->printing, 'unavailable')],
            'removed'        => [false, fn (User $s) => $this->item($s, $this->printing)->removeByAdmin()],
            'deleted'        => [false, fn (User $s) => $this->item($s, $this->printing)->delete()],
            'suspended'      => [false, function (User $s) {
                $this->item($s, $this->printing);
                $s->forceFill(['accountStatus' => 'suspended'])->save();
            }],
        ];

        $matric = 2022000010;
        foreach ($cases as $label => [$expected, $setUp]) {
            $user = $this->student('Seller '.$label, (string) $matric++, seller: true);
            $setUp($user);
            $seller = $user->student->seller->fresh();

            $this->assertSame($expected, UrgentRequest::matchingSeller($seller)->whereKey($urgentRequest->urgentReqID)->exists(), "feed: {$label}");
            $this->assertSame($expected, $urgentRequest->targetSellers()->whereKey($seller->sellerID)->exists(), "targeting: {$label}");
            $this->assertSame($expected, $urgentRequest->matchesSeller($seller->sellerID), "accept: {$label}");
        }

        // A seller never matches their own request, in any direction.
        $own = $this->urgentRequest($user = $this->student('Seller own', (string) $matric, seller: true), $this->printing);
        $this->item($user, $this->printing);
        $seller = $user->student->seller->fresh();
        $this->assertFalse(UrgentRequest::matchingSeller($seller)->whereKey($own->urgentReqID)->exists());
        $this->assertFalse($own->targetSellers()->whereKey($seller->sellerID)->exists());
        $this->assertFalse($own->matchesSeller($seller->sellerID));
    }

    /**
     * A suspended buyer can never pay, so their still-live request drops out
     * of every seller's feed, targeting and accept - in all three ways in.
     */
    public function test_a_suspended_buyers_live_request_can_no_longer_be_accepted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $user = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->item($user, $this->printing);
        $seller = $user->student->seller;
        $urgentRequest = $this->urgentRequest($buyer);

        $this->assertTrue($urgentRequest->matchesSeller($seller->sellerID));

        $buyer->forceFill(['accountStatus' => 'suspended'])->save();

        $this->assertFalse(UrgentRequest::matchingSeller($seller)->whereKey($urgentRequest->urgentReqID)->exists());
        $this->assertFalse($urgentRequest->targetSellers()->whereKey($seller->sellerID)->exists());
        $this->assertFalse($urgentRequest->matchesSeller($seller->sellerID));

        $this->actingAs($user)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', 'This request is no longer available.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $urgentRequest->fresh()->urgentReqStatus);
    }

    /** Callers other than the controller (seeder, tests) cannot skip the rule. */
    public function test_accept_by_refuses_a_seller_who_no_longer_matches(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $user = $this->student('Aina Sofea', '2021000002', seller: true);
        $item = $this->item($user, $this->printing);
        $seller = $user->student->seller;
        $urgentRequest = $this->urgentRequest($buyer);

        // Another request pauses the item after this seller was loaded.
        Item::findOrFail($item->itemID)->markUnavailable();

        try {
            $urgentRequest->acceptBy($seller);
            $this->fail('A seller who no longer matches accepted the request.');
        } catch (\RuntimeException $refusal) {
            $this->assertSame(self::NO_LONGER_MATCHES, $refusal->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('active', $urgentRequest->fresh()->urgentReqStatus);
    }

    // --- ACCEPTING ---
    public function test_accepting_creates_the_order_at_the_buyers_price_and_closes_the_request(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $other = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->item($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer, price: '7.50');

        $response = $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept", [
            // None of these client-controlled values belongs to UC24.
            'agreedPrice' => '0.01',
            'orderQuantity'     => 99,
            'sellerID'    => $other->userID,
            'orderStatus'       => 'completed',
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('selling.orders.show', $order))
            ->assertSessionHas('status', 'Request accepted. Wait for the buyer to pay RM7.50.');

        $this->assertSame($buyer->userID, $order->buyerID);
        $this->assertSame($seller->userID, $order->sellerID);
        $this->assertNull($order->itemID);
        $this->assertSame($urgentRequest->urgentReqID, $order->urgentReqID);
        $this->assertSame(1, $order->orderQuantity);
        $this->assertSame('7.50', $order->agreedPrice);
        $this->assertSame('accepted', $order->orderStatus);
        $this->assertSame('accepted', $urgentRequest->fresh()->urgentReqStatus);
    }

    public function test_the_buyer_sees_who_accepted_and_a_link_to_the_order(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->item($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->urgentReqID}")
            ->assertOk()
            ->assertSee('Waiting for a seller to accept')
            ->assertSee('you pay RM5.00')
            // The page watches itself while active, and shows the draining dial.
            ->assertSee('data-live-status="active"', false)
            ->assertSee('class="live-dial"', false)
            ->assertSee('js/urgent-request-live.js', false)
            ->assertDontSee('data-stamp', false);

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept");
        $order = Order::firstOrFail();

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->urgentReqID}")
            ->assertOk()
            ->assertSee('Aina Sofea accepted')
            // Once accepted, the watcher stops (no active status) and the stamp shows.
            ->assertDontSee('data-live-status="active"', false)
            ->assertSee('data-stamp="'.$urgentRequest->urgentReqID.'"', false)
            ->assertDontSee('class="live-dial"', false)
            ->assertSee('Order #'.$order->orderID.' for RM5.00')
            ->assertSee(route('orders.show', $order), false);

        $this->actingAs($buyer)->get('/urgent-requests?filter=accepted')
            ->assertOk()
            ->assertSee('Accepted by Aina Sofea');
    }

    public function test_a_cancelled_order_shows_its_request_as_cancelled_not_accepted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', buyer: false, seller: true);
        $this->item($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer, $this->printing, 'Print my slides');
        $order = $urgentRequest->acceptBy($seller->student->seller);

        $this->assertSame(UrgentRequestStatus::Accepted, $urgentRequest->fresh()->effectiveStatus());

        $this->actingAs($buyer)->post(route('orders.cancel', $order))->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $order->fresh()->orderStatus);
        $this->assertSame(UrgentRequestStatus::Cancelled, $urgentRequest->fresh()->effectiveStatus());

        // Buyer: its own tab, and no longer counted as accepted.
        $this->get('/urgent-requests?filter=cancelled')
            ->assertSee('Print my slides')
            ->assertSee('urgent-request-status-cancelled', false)
            ->assertViewHas('counts', ['active' => 0, 'accepted' => 0, 'cancelled' => 1, 'expired' => 0]);
        $this->get('/urgent-requests?filter=accepted')->assertDontSee('Print my slides');
        $this->get(route('urgent-requests.show', $urgentRequest))
            ->assertSee('data-live-status="cancelled"', false)
            ->assertDontSee('data-stamp', false);

        // Admin monitoring says the same.
        $admin = User::create(['userName' => 'Admin', 'userEmail' => 'admin@uitm.edu.my', 'userPass' => 'password123']);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();

        $this->actingAs($admin)->get('/admin/urgent-requests?status=cancelled')
            ->assertSee('Print my slides')
            ->assertSee('transaction-urgent-request-cancelled', false);
        $this->get('/admin/urgent-requests?status=accepted')->assertDontSee('Print my slides');
    }

    public function test_the_second_seller_is_told_the_request_was_taken(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->item($aina, $this->printing);
        $this->item($danish, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($aina)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept")->assertRedirect();

        $this->actingAs($danish)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', 'Another seller has already accepted this request.');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame($aina->userID, Order::firstOrFail()->sellerID);
    }

    public function test_an_expired_request_cannot_be_accepted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->item($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);
        $urgentRequest->forceFill(['urgentReqExpiresAt' => now()->subSecond()])->save();

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept")
            ->assertRedirect(route('urgent-requests.available'))
            ->assertSessionHas('problem', 'This request has expired.');

        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($buyer)->get("/urgent-requests/{$urgentRequest->urgentReqID}")
            ->assertOk()
            ->assertSee('No seller accepted in time')
            ->assertSee('Post a new request')
            ->assertSee('href="'.route('urgent-requests.create').'"', false);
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
        $this->item($seller, $this->printing);
        $urgentRequest = $this->urgentRequest($buyer);

        $this->actingAs($seller)->post("/urgent-requests/{$urgentRequest->urgentReqID}/accept");
        $order = Order::firstOrFail();

        $this->actingAs($seller)->get('/selling/orders')
            ->assertOk()
            ->assertSee(route('selling.orders.show', $order), false)
            // Readable words, not the model's class name.
            ->assertSee('Urgent request: Printing')
            ->assertDontSee('UrgentRequest:');
    }

    public function test_navigation_count_is_for_open_matching_live_requests(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->item($seller, $this->printing);
        $first = $this->urgentRequest($buyer, $this->printing, 'First matching job');
        $this->urgentRequest($buyer, $this->printing, 'Second matching job');
        $this->urgentRequest($buyer, $this->transport, 'Not a matching job');
        $this->urgentRequest($seller, $this->printing, 'My own job');
        $this->urgentRequest($buyer, $this->printing, 'Expired job')
            ->forceFill(['urgentReqExpiresAt' => now()->subMinute()])->save();
        $this->urgentRequest($buyer, $this->printing, 'Closed job')->markAccepted();

        // The count and the feed come from the same rule, so they agree.
        $this->actingAs($seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee('aria-label="2 open matching urgent requests"', false)
            ->assertSee('First matching job')
            ->assertSee('Second matching job')
            ->assertDontSee('My own job')
            ->assertDontSee('Expired job')
            ->assertDontSee('Closed job');

        $this->actingAs($seller)->post("/urgent-requests/{$first->urgentReqID}/accept");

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
