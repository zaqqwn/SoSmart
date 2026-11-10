<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC20 View Available Request and UC21 Respond Request. */
class RespondToBroadcastTest extends TestCase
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

    private function broadcast(User $buyer, Category $category, string $description = 'Need urgent help'): Broadcast
    {
        return Broadcast::raise($buyer->student->buyer, $category->id, $description, '5.00');
    }

    // --- ACCESS AND MATCHING ---
    public function test_a_guest_is_sent_to_login_for_every_response_action(): void
    {
        $this->get('/broadcasts/available')->assertRedirect('/login');
        $this->get('/broadcasts/1/respond')->assertRedirect('/login');
        $this->post('/broadcasts/1/respond')->assertRedirect('/login');
    }

    public function test_a_student_without_a_seller_profile_cannot_respond(): void
    {
        $buyerOnly = $this->student('Buyer Only', '2021000001');

        $this->actingAs($buyerOnly)->get('/broadcasts/available')->assertForbidden();
        $this->actingAs($buyerOnly)->get('/broadcasts/1/respond')->assertForbidden();
        $this->actingAs($buyerOnly)->post('/broadcasts/1/respond', ['proposed_price' => '5.00'])
            ->assertForbidden();
    }

    public function test_available_feed_contains_only_live_matching_requests_and_excludes_own(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->listing($seller, $this->printing);

        $buyer = $this->student('Arif Iskandar', '2021000002');
        $matching = $this->broadcast($buyer, $this->printing, 'Print my report');
        $this->broadcast($buyer, $this->transport, 'Drive me to KTM');

        $expired = $this->broadcast($buyer, $this->printing, 'Expired printing');
        $expired->forceFill(['expires_at' => now()->subMinute()])->save();

        $closed = $this->broadcast($buyer, $this->printing, 'Closed printing');
        $closed->close();

        $own = $this->broadcast($seller, $this->printing, 'My own request');

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertOk()
            ->assertSee('Print my report')
            ->assertDontSee('Drive me to KTM')
            ->assertDontSee('Expired printing')
            ->assertDontSee('Closed printing')
            ->assertDontSee('My own request')
            ->assertSee(route('broadcasts.respond', $matching), false)
            ->assertDontSee(route('broadcasts.respond', $own), false);
    }

    public function test_an_opted_out_seller_sees_the_explanation_and_cannot_open_a_request_directly(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true, available: false);
        $this->listing($seller, $this->printing);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertOk()
            ->assertSee('Emergency work is turned off');

        $this->actingAs($seller)->get("/broadcasts/{$broadcast->id}/respond")->assertNotFound();
        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", ['proposed_price' => '6.00'])
            ->assertNotFound();
    }

    public function test_a_paused_listing_does_not_make_the_seller_eligible(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->listing($seller, $this->printing, 'unavailable');
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $broadcast = $this->broadcast($buyer, $this->printing, 'Print my report');

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertOk()
            ->assertDontSee('Print my report');

        $this->actingAs($seller)->get("/broadcasts/{$broadcast->id}/respond")->assertNotFound();
    }

    // --- SEALED RESPONSE ---
    public function test_competing_sellers_price_and_message_are_not_exposed(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $viewer = $this->student('Aina Sofea', '2021000002', seller: true);
        $competitor = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->listing($viewer, $this->printing);
        $this->listing($competitor, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        BroadcastResponse::place(
            $broadcast,
            $competitor->student->seller,
            '77.77',
            'Secret competitor message'
        );

        $this->actingAs($viewer)->get('/broadcasts/available')
            ->assertOk()
            ->assertSee('1 sealed offer')
            ->assertDontSee('77.77')
            ->assertDontSee('Secret competitor message');

        $this->actingAs($viewer)->get("/broadcasts/{$broadcast->id}/respond")
            ->assertOk()
            ->assertDontSee('77.77')
            ->assertDontSee('Secret competitor message');
    }

    public function test_price_is_required_and_invalid_input_creates_nothing(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", [
            'proposed_price' => '1.999',
            'message' => str_repeat('x', 501),
        ])->assertSessionHasErrors(['proposed_price', 'message']);

        $this->assertDatabaseCount('broadcast_responses', 0);
    }

    public function test_first_offer_uses_authenticated_seller_and_reaches_the_buyer(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $other = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->listing($seller, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", [
            'proposed_price' => '7.50',
            'message' => 'I can collect it now.',
            'seller_id' => $other->id,
            'broadcast_id' => 999,
            'status' => 'accepted',
        ])->assertRedirect(route('broadcasts.respond', $broadcast))
          ->assertSessionHas('status', 'Offer sent to the buyer.');

        $response = BroadcastResponse::firstOrFail();
        $this->assertSame($broadcast->id, $response->broadcast_id);
        $this->assertSame($seller->id, $response->seller_id);
        $this->assertSame('pending', $response->status);
        $this->assertSame('7.50', $response->proposed_price);

        // No inbox: the buyer sees the offer on their own request page.
        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()->assertSee('RM7.50')->assertSee('Aina Sofea');
    }

    /** Update Offer was removed: one sealed offer per seller, final once sent. */
    public function test_a_sent_offer_cannot_be_changed(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", [
            'proposed_price' => '8.00', 'message' => 'First message',
        ]);

        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", [
            'proposed_price' => '60.00', 'message' => '',
        ])->assertRedirect(route('broadcasts.available'))
          ->assertSessionHas('problem', 'You have already sent an offer for this request. Offers cannot be changed once sent.');

        $this->assertDatabaseCount('broadcast_responses', 1);
        $response = BroadcastResponse::firstOrFail();
        $this->assertSame('8.00', $response->proposed_price);
        $this->assertSame('First message', $response->message);
    }

    public function test_the_respond_page_shows_a_sent_offer_read_only(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($seller)->get("/broadcasts/{$broadcast->id}/respond")
            ->assertOk()
            ->assertSee('Send offer')
            ->assertSee(route('broadcasts.respond.store', $broadcast), false);

        $this->actingAs($seller)->post("/broadcasts/{$broadcast->id}/respond", ['proposed_price' => '8.00']);

        $this->actingAs($seller)->get("/broadcasts/{$broadcast->id}/respond")
            ->assertOk()
            ->assertSee('RM8.00')
            ->assertSee('Offers cannot be changed once sent.')
            ->assertDontSee('Update offer')
            ->assertDontSee('name="proposed_price"', false);

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertSee('View your offer')
            ->assertDontSee('Edit offer');
    }

    public function test_two_eligible_sellers_each_get_one_separate_response(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $this->listing($aina, $this->printing);
        $this->listing($danish, $this->printing);
        $broadcast = $this->broadcast($buyer, $this->printing);

        $this->actingAs($aina)->post("/broadcasts/{$broadcast->id}/respond", ['proposed_price' => '6.00']);
        $this->actingAs($danish)->post("/broadcasts/{$broadcast->id}/respond", ['proposed_price' => '7.00']);

        $this->assertDatabaseCount('broadcast_responses', 2);
        $this->assertDatabaseHas('broadcast_responses', ['seller_id' => $aina->id, 'proposed_price' => '6.00']);
        $this->assertDatabaseHas('broadcast_responses', ['seller_id' => $danish->id, 'proposed_price' => '7.00']);
    }

    public function test_expired_closed_own_and_wrong_category_requests_cannot_be_answered_directly(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $this->listing($seller, $this->printing);
        $buyer = $this->student('Arif Iskandar', '2021000002');

        $expired = $this->broadcast($buyer, $this->printing);
        $expired->forceFill(['expires_at' => now()->subMinute()])->save();
        $closed = $this->broadcast($buyer, $this->printing);
        $closed->close();
        $wrongCategory = $this->broadcast($buyer, $this->transport);
        $own = $this->broadcast($seller, $this->printing);

        foreach ([$expired, $closed, $wrongCategory, $own] as $blocked) {
            $this->actingAs($seller)
                ->post("/broadcasts/{$blocked->id}/respond", ['proposed_price' => '5.00'])
                ->assertNotFound();
        }

        $this->assertDatabaseCount('broadcast_responses', 0);
    }

    public function test_navigation_count_is_for_unanswered_matching_live_requests(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($seller, $this->printing);
        $first = $this->broadcast($buyer, $this->printing, 'First matching job');
        $this->broadcast($buyer, $this->printing, 'Second matching job');
        $this->broadcast($buyer, $this->transport, 'Not a matching job');

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertOk()
            ->assertSee('aria-label="2 unanswered matching broadcasts"', false);

        $this->actingAs($seller)->post("/broadcasts/{$first->id}/respond", ['proposed_price' => '5.00']);

        $this->actingAs($seller)->get('/broadcasts/available')
            ->assertOk()
            ->assertSee('aria-label="1 unanswered matching broadcast"', false)
            ->assertSee('Your offer');
    }
}
