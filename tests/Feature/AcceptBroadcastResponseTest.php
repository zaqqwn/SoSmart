<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BroadcastOfferAccepted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC16 Accept Broadcast Response. */
class AcceptBroadcastResponseTest extends TestCase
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

    // --- FIXTURES ---
    private function student(string $name, string $matric, bool $buyer = true, bool $seller = false): User
    {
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
            $student->seller()->create([]);
        }

        return $user->refresh();
    }

    private function broadcast(User $buyer, string $description = 'Print my report now'): Broadcast
    {
        return Broadcast::raise(
            $buyer->student->buyer,
            $this->printing->id,
            $description,
            '5.00'
        );
    }

    private function offer(Broadcast $broadcast, User $seller, string $price, ?string $message = null): BroadcastResponse
    {
        return BroadcastResponse::place(
            $broadcast,
            $seller->student->seller,
            $price,
            $message
        );
    }

    // --- COMPARISON PAGE ---
    public function test_buyer_sees_offers_cheapest_first_with_themed_accept_dialogs(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $broadcast = $this->broadcast($buyer);

        $this->offer($broadcast, $aina, '8.50', 'I can collect it in ten minutes.');
        $cheap = $this->offer($broadcast, $danish, '6.00', 'I am beside the print shop now.');

        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('Compare 2 offers')
            ->assertSeeInOrder(['Danish Haikal', 'RM6.00', 'Aina Sofea', 'RM8.50'])
            ->assertSee('I am beside the print shop now.')
            ->assertSee('data-dialog="acceptOfferDialog'.$cheap->id.'"', false)
            ->assertSee('<dialog id="acceptOfferDialog'.$cheap->id.'" class="modal confirm-modal confirm-modal-amber"', false)
            ->assertSee('Accept and create order')
            ->assertDontSee("return confirm(", false);
    }

    public function test_request_without_offers_shows_the_waiting_state(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $broadcast = $this->broadcast($buyer);

        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('Waiting for matching sellers')
            ->assertDontSee('Accept offer');
    }

    // --- ACCESS CONTROL ---
    public function test_guest_admin_and_another_buyer_cannot_accept_an_offer(): void
    {
        $owner = $this->student('Arif Iskandar', '2021000001');
        $otherBuyer = $this->student('Mei Ling', '2021000002');
        $seller = $this->student('Aina Sofea', '2021000003', seller: true);
        $broadcast = $this->broadcast($owner);
        $offer = $this->offer($broadcast, $seller, '7.00');
        $url = "/broadcasts/{$broadcast->id}/responses/{$offer->id}/accept";

        $this->post($url)->assertRedirect('/login');
        $this->actingAs($otherBuyer)->post($url)->assertNotFound();

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uitm.edu.my', 'password' => 'password123']);
        $admin->role = 'admin';
        $admin->account_status = 'verified';
        $admin->email_verified_at = now();
        $admin->save();
        $this->actingAs($admin)->post($url)->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('pending', $offer->fresh()->status);
    }

    public function test_response_must_belong_to_the_broadcast_in_the_url(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $first = $this->broadcast($buyer, 'First request');
        $second = $this->broadcast($buyer, 'Second request');
        $offer = $this->offer($second, $seller, '7.00');

        $this->actingAs($buyer)
            ->post("/broadcasts/{$first->id}/responses/{$offer->id}/accept")
            ->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
    }

    // --- ATOMIC ACCEPTANCE ---
    public function test_accepting_one_offer_creates_the_exact_order_and_declines_the_others(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $winner = $this->student('Aina Sofea', '2021000002', seller: true);
        $loser = $this->student('Danish Haikal', '2021000003', seller: true);
        $broadcast = $this->broadcast($buyer);
        $winningOffer = $this->offer($broadcast, $winner, '7.50', 'Ready now.');
        $losingOffer = $this->offer($broadcast, $loser, '6.00', 'Also ready.');

        $httpResponse = $this->actingAs($buyer)->post(
            "/broadcasts/{$broadcast->id}/responses/{$winningOffer->id}/accept",
            [
                // None of these client-controlled values belongs to UC16.
                'quantity' => 99,
                'agreed_price' => '0.01',
                'seller_id' => $loser->id,
                'status' => 'completed',
            ]
        );

        $order = Order::firstOrFail();
        $httpResponse->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status', 'Offer accepted. Your order is ready for payment to Aina Sofea.');

        $this->assertSame($buyer->id, $order->buyer_id);
        $this->assertSame($winner->id, $order->seller_id);
        $this->assertNull($order->listing_id);
        $this->assertSame($broadcast->id, $order->broadcast_id);
        $this->assertSame(1, $order->quantity);
        $this->assertSame('7.50', $order->agreed_price);
        $this->assertSame('7.50', $order->total());
        $this->assertSame('accepted', $order->status);
        $this->assertNull($order->notes);

        $this->assertSame('closed', $broadcast->fresh()->status);
        $this->assertSame('accepted', $winningOffer->fresh()->status);
        $this->assertSame('declined', $losingOffer->fresh()->status);
    }

    public function test_winning_seller_receives_one_database_notification(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $broadcast = $this->broadcast($buyer);
        $offer = $this->offer($broadcast, $seller, '7.50');

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$offer->id}/accept");

        $notification = $seller->fresh()->notifications->sole();
        $this->assertSame(BroadcastOfferAccepted::class, $notification->type);
        $this->assertSame($broadcast->id, $notification->data['broadcast_id']);
        $this->assertSame(Order::firstOrFail()->id, $notification->data['order_id']);
        $this->assertSame('Arif Iskandar', $notification->data['buyer_name']);
        $this->assertSame('7.50', $notification->data['agreed_price']);
    }

    public function test_an_offer_received_in_time_can_still_be_accepted_after_the_window_ends(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $broadcast = $this->broadcast($buyer);
        $offer = $this->offer($broadcast, $seller, '7.00');
        $broadcast->markExpired();

        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('The response window ended, but you can still choose an offer received in time.')
            ->assertSee('Accept offer');

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$offer->id}/accept")
            ->assertRedirect();

        $this->assertSame('accepted', Order::firstOrFail()->status);
        $this->assertSame('closed', $broadcast->fresh()->status);
    }

    public function test_a_second_stale_acceptance_cannot_create_another_order_or_change_the_winner(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', seller: true);
        $danish = $this->student('Danish Haikal', '2021000003', seller: true);
        $broadcast = $this->broadcast($buyer);
        $winner = $this->offer($broadcast, $aina, '8.00');
        $stale = $this->offer($broadcast, $danish, '7.00');

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$winner->id}/accept")
            ->assertRedirect();

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$stale->id}/accept")
            ->assertRedirect(route('broadcasts.show', $broadcast))
            ->assertSessionHas('problem', 'An offer has already been accepted for this request.');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame($aina->id, Order::firstOrFail()->seller_id);
        $this->assertSame('accepted', $winner->fresh()->status);
        $this->assertSame('declined', $stale->fresh()->status);
    }

    public function test_offer_from_a_seller_suspended_after_bidding_cannot_be_accepted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $broadcast = $this->broadcast($buyer);
        $offer = $this->offer($broadcast, $seller, '7.00');

        $seller->account_status = 'suspended';
        $seller->save();

        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('Unavailable')
            ->assertSee('This seller cannot receive a new order.')
            ->assertDontSee('data-dialog="acceptOfferDialog'.$offer->id.'"', false);

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$offer->id}/accept")
            ->assertSessionHas('problem', 'This seller is no longer available for new orders.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('pending', $offer->fresh()->status);
        $this->assertSame('active', $broadcast->fresh()->status);
    }

    public function test_closed_request_shows_the_winner_and_links_to_the_created_order(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $broadcast = $this->broadcast($buyer);
        $offer = $this->offer($broadcast, $seller, '7.00');

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/{$offer->id}/accept");
        $order = Order::firstOrFail();

        $this->actingAs($buyer)->get("/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('Selected')
            ->assertSee('The selected offer has become order #'.$order->id.'.')
            ->assertSee(route('orders.show', $order), false)
            ->assertDontSee('Accept offer');
    }

    public function test_malformed_response_identifier_is_not_found(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $broadcast = $this->broadcast($buyer);

        $this->actingAs($buyer)
            ->post("/broadcasts/{$broadcast->id}/responses/not-a-number/accept")
            ->assertNotFound();
    }
}
