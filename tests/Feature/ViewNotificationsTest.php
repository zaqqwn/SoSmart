<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Notifications\BroadcastOfferAccepted;
use App\Notifications\BroadcastPosted;
use App\Notifications\BroadcastResponseReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** UC05 View Notifications. */
class ViewNotificationsTest extends TestCase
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
    private function student(string $name, string $matric): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $matric.'@student.uitm.edu.my',
            'password' => 'password123',
        ]);
        $user->account_status = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
        $student->buyer()->create([]);
        $student->seller()->create(['is_available' => true]);

        return $user->refresh();
    }

    private function listing(User $seller): Listing
    {
        return $seller->student->seller->listings()->create([
            'category_id' => $this->printing->id,
            'title' => 'Fast printing',
            'description' => 'Available around campus.',
            'price' => '5.00',
            'availability_status' => 'available',
        ]);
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

    private function notifyPosted(User $seller, Broadcast $broadcast): DatabaseNotification
    {
        $seller->notify(new BroadcastPosted($broadcast->load('category')));

        return $seller->notifications()->where('type', BroadcastPosted::class)->firstOrFail();
    }

    private function response(Broadcast $broadcast, User $seller): BroadcastResponse
    {
        return BroadcastResponse::place(
            $broadcast,
            $seller->student->seller,
            '7.50',
            'I can help now.'
        );
    }

    // --- ACCESS AND EMPTY STATE ---
    public function test_a_guest_is_sent_to_login_for_every_notification_action(): void
    {
        $uuid = (string) Str::uuid();

        $this->get('/notifications')->assertRedirect('/login');
        $this->post('/notifications/read-all')->assertRedirect('/login');
        $this->post("/notifications/{$uuid}/open")->assertRedirect('/login');
    }

    public function test_an_empty_inbox_has_a_clear_empty_state(): void
    {
        $user = $this->student('Aina Sofea', '2021000001');

        $this->actingAs($user)->get('/notifications')
            ->assertOk()
            ->assertSee('You are all caught up')
            ->assertSee('Always stored in your inbox.')
            ->assertSee('Unread')
            ->assertSee('All');
    }

    // --- LIST, FILTER AND ESCAPING ---
    public function test_unread_is_the_default_and_all_includes_read_notifications(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $this->listing($seller);

        $read = $this->notifyPosted($seller, $this->broadcast($buyer, 'Already opened request'));
        $read->markAsRead();
        $this->notifyPosted($seller, $this->broadcast($buyer, 'Fresh unread request'));

        $this->actingAs($seller)->get('/notifications')
            ->assertOk()
            ->assertSee('1</strong> unread update', false)
            ->assertSee('Fresh unread request')
            ->assertDontSee('Already opened request');

        $this->actingAs($seller)->get('/notifications?filter=all')
            ->assertOk()
            ->assertSee('Fresh unread request')
            ->assertSee('Already opened request');
    }

    public function test_known_notification_types_show_useful_wording_and_escape_stored_text(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $this->listing($seller);

        $broadcast = $this->broadcast($buyer, '<script>alert("x")</script> urgent report');
        $this->notifyPosted($seller, $broadcast);
        $offer = $this->response($broadcast, $seller);
        $buyer->notify(new BroadcastResponseReceived($offer->load(['seller.user', 'broadcast.category'])));
        $order = $offer->accept();
        $seller->notify(new BroadcastOfferAccepted(
            $offer->load(['broadcast.category', 'broadcast.buyer.user']),
            $order
        ));

        $this->actingAs($seller)->get('/notifications?filter=all')
            ->assertSee('New emergency Printing request')
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; urgent report', false)
            ->assertDontSee('<script>alert("x")</script>', false)
            ->assertSee('Your broadcast offer was accepted')
            ->assertSee('View incoming order');

        $this->actingAs($buyer)->get('/notifications?filter=all')
            ->assertSee('Aina Sofea responded to your broadcast')
            ->assertSee('Offer for Printing: RM7.50.')
            ->assertSee('Compare offers');
    }

    public function test_navigation_badge_counts_only_unread_notifications(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $this->listing($seller);

        $read = $this->notifyPosted($seller, $this->broadcast($buyer, 'Read'));
        $read->markAsRead();
        $this->notifyPosted($seller, $this->broadcast($buyer, 'Unread one'));
        $this->notifyPosted($seller, $this->broadcast($buyer, 'Unread two'));

        $this->actingAs($seller)->get('/browse')
            ->assertOk()
            ->assertSee('aria-label="2 unread notifications"', false);
    }

    // --- SAFE DESTINATIONS ---
    public function test_opening_a_live_matching_broadcast_marks_it_read_and_opens_the_response_form(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $this->listing($seller);
        $broadcast = $this->broadcast($buyer);
        $notification = $this->notifyPosted($seller, $broadcast);

        $this->actingAs($seller)
            ->post("/notifications/{$notification->id}/open")
            ->assertRedirect(route('broadcasts.respond', $broadcast));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_stale_broadcast_notification_marks_read_and_falls_back_to_available_requests(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $this->listing($seller);
        $broadcast = $this->broadcast($buyer);
        $notification = $this->notifyPosted($seller, $broadcast);
        $broadcast->markExpired();

        $this->actingAs($seller)
            ->post("/notifications/{$notification->id}/open")
            ->assertRedirect(route('broadcasts.available'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_response_notification_opens_the_buyers_own_broadcast(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $broadcast = $this->broadcast($buyer);
        $offer = $this->response($broadcast, $seller);
        $buyer->notify(new BroadcastResponseReceived($offer->load(['seller.user', 'broadcast.category'])));
        $notification = $buyer->notifications()->firstOrFail();

        $this->actingAs($buyer)
            ->post("/notifications/{$notification->id}/open")
            ->assertRedirect(route('broadcasts.show', $broadcast));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_accepted_offer_notification_opens_the_sellers_incoming_order(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $broadcast = $this->broadcast($buyer);
        $offer = $this->response($broadcast, $seller);
        $order = $offer->accept();
        $seller->notify(new BroadcastOfferAccepted(
            $offer->load(['broadcast.category', 'broadcast.buyer.user']),
            $order
        ));
        $notification = $seller->notifications()->firstOrFail();

        $this->actingAs($seller)
            ->post("/notifications/{$notification->id}/open")
            ->assertRedirect(route('selling.orders.show', $order));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    // --- OWNERSHIP AND FALLBACKS ---
    public function test_one_user_cannot_open_another_users_notification(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002');
        $intruder = $this->student('Mei Ling', '2021000003');
        $notification = $this->notifyPosted($seller, $this->broadcast($buyer));

        $this->actingAs($intruder)
            ->post("/notifications/{$notification->id}/open")
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_changes_only_the_signed_in_users_notifications(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002');
        $mei = $this->student('Mei Ling', '2021000003');
        $this->notifyPosted($aina, $this->broadcast($buyer, 'For Aina'));
        $meiNotification = $this->notifyPosted($mei, $this->broadcast($buyer, 'For Mei'));

        $this->actingAs($aina)->post('/notifications/read-all')
            ->assertRedirect(route('notifications.index', ['filter' => 'all']))
            ->assertSessionHas('status', 'All notifications marked as read.');

        $this->assertSame(0, $aina->fresh()->unreadNotifications()->count());
        $this->assertNull($meiNotification->fresh()->read_at);
    }

    public function test_unknown_notification_data_never_becomes_a_redirect_url(): void
    {
        $user = $this->student('Aina Sofea', '2021000001');
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\RemovedNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['url' => 'https://evil.example/steal']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->get('/notifications')
            ->assertOk()
            ->assertSee('Marketplace notification')
            ->assertDontSee('evil.example');

        $this->actingAs($user)->post("/notifications/{$id}/open")
            ->assertRedirect(route('notifications.index', ['filter' => 'all']));

        $this->assertNotNull(DB::table('notifications')->where('id', $id)->value('read_at'));
    }

    public function test_bad_filter_shapes_fall_back_safely_and_bad_ids_are_not_found(): void
    {
        $user = $this->student('Aina Sofea', '2021000001');

        $this->actingAs($user)->get('/notifications?filter[]=all')
            ->assertOk()
            ->assertSee('You are all caught up');

        $this->actingAs($user)->post('/notifications/not-a-uuid/open')->assertNotFound();
    }
}
