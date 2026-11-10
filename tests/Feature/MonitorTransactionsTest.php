<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** UC22 View Dashboard, UC29 View Order and Payment, UC30 View Broadcast Details. */
class MonitorTransactionsTest extends TestCase
{
    use RefreshDatabase;

    // --- FIXTURES ---
    private function admin(): User
    {
        $user = User::create([
            'name' => 'Encik Rahman',
            'email' => 'rahman@uitm.edu.my',
            'password' => 'password123',
        ]);
        $user->role = 'admin';
        $user->account_status = 'verified';
        $user->email_verified_at = now();
        $user->save();
        $user->admin()->create(['staff_id' => 'STAFF001']);

        return $user->refresh();
    }

    private function student(string $name, string $matric, bool $seller = false): User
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
        if ($seller) {
            $student->seller()->create(['is_available' => true]);
        }

        return $user->refresh();
    }

    private function category(string $name = 'Printing', string $slug = 'printing'): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => $slug,
            'icon' => $slug === 'transport' ? 'car' : 'print',
            'type' => 'service',
        ]);
    }

    private function listing(
        User $seller,
        Category $category,
        string $title = 'Fast printing',
        string $price = '2.50'
    ): Listing {
        return $seller->student->seller->listings()->create([
            'category_id' => $category->id,
            'title' => $title,
            'description' => 'Reliable campus service.',
            'price' => $price,
            'price_unit' => 'per job',
            'availability_status' => 'available',
        ])->refresh();
    }

    private function listingOrder(
        User $buyer,
        Listing $listing,
        string $status = 'pending',
        int $quantity = 1,
        ?string $notes = null
    ): Order {
        $order = Order::fromListing($buyer->student->buyer, $listing, $quantity, $notes);
        $order->status = $status;
        if (in_array($status, ['delivered', 'completed'], true)) {
            $order->delivered_at = now();
        }
        $order->save();

        return $order->refresh();
    }

    private function payment(Order $order, string $status): Payment
    {
        $payment = $order->payment()->create(['receipt_path' => "receipts/order-{$order->id}.jpg"]);
        $payment->status = $status;
        $payment->verified_at = $status === 'verified' ? now() : null;
        $payment->save();

        return $payment->refresh();
    }

    // --- ADMIN GATE AND DASHBOARD ---
    public function test_uc19_pages_require_an_administrator(): void
    {
        $student = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $order = $this->listingOrder($student, $this->listing($seller, $category));
        $broadcast = Broadcast::raise($student->student->buyer, $category->id);

        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->id}", '/admin/broadcasts', "/admin/broadcasts/{$broadcast->id}"] as $uri) {
            $this->get($uri)->assertRedirect('/login');
            $this->actingAs($student)->get($uri)->assertForbidden();
            $this->post('/logout');
        }
    }

    public function test_dashboard_shows_accurate_read_only_kpis_and_recent_activity(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $listing = $this->listing($seller, $category);

        $open = $this->listingOrder($buyer, $listing, 'pending', 2);       // RM5.00
        $paid = $this->listingOrder($buyer, $listing, 'in_progress', 1);  // RM2.50
        $this->payment($paid, 'verified');
        $this->listingOrder($buyer, $listing, 'cancelled', 4);            // excluded RM10.00
        $broadcast = Broadcast::raise($buyer->student->buyer, $category->id, 'Urgent printing');

        $before = [Order::count(), Payment::count(), Broadcast::count()];

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Non-cancelled order value')
            ->assertSee('RM7.50')
            ->assertSee('Not platform revenue')
            ->assertSee('Verified payments')
            ->assertSee('Live broadcasts')
            ->assertSee("#{$open->id}")
            ->assertSee("#{$broadcast->id}")
            ->assertSee('Monitoring only')
            ->assertSee('Orders &amp; payments', false);

        $this->assertSame($before, [Order::count(), Payment::count(), Broadcast::count()]);
    }

    // --- ORDER AND PAYMENT OVERSIGHT ---
    public function test_admin_can_search_orders_by_id_people_matric_and_source(): void
    {
        $admin = $this->admin();
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei = $this->student('Mei Ling', '2021000002');
        $aina = $this->student('Aina Sofea', '2021000003', true);
        $danish = $this->student('Danish Haikal', '2021000004', true);
        $category = $this->category();
        $printing = $this->listing($aina, $category, 'Thesis printing');
        $binding = $this->listing($danish, $category, 'Report binding');
        $first = $this->listingOrder($arif, $printing);
        $second = $this->listingOrder($mei, $binding);

        foreach (["#{$first->id}", 'Arif', '2021000001', 'Aina', 'Thesis'] as $term) {
            $this->actingAs($admin)->get('/admin/orders?q='.urlencode($term))
                ->assertOk()->assertSee('Thesis printing')->assertDontSee('Report binding');
        }

        $this->actingAs($admin)->get('/admin/orders?q=Report')
            ->assertSee('Report binding')->assertDontSee('Thesis printing');
        $this->assertNotSame($first->id, $second->id);
    }

    public function test_order_status_payment_and_source_filters_work_together(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $listing = $this->listing($seller, $category, 'Listing source');

        $none = $this->listingOrder($buyer, $listing, 'pending');
        $pending = $this->listingOrder($buyer, $listing, 'accepted');
        $this->payment($pending, 'pending');
        $verified = $this->listingOrder($buyer, $listing, 'in_progress');
        $this->payment($verified, 'verified');
        $rejected = $this->listingOrder($buyer, $listing, 'accepted');
        $this->payment($rejected, 'rejected');

        $broadcast = Broadcast::raise($buyer->student->buyer, $category->id, 'Urgent report');
        $response = BroadcastResponse::place($broadcast, $seller->student->seller, '8.00', 'Can do now');
        $broadcastOrder = $response->accept();

        $this->actingAs($admin)->get('/admin/orders?status=in_progress&payment=verified&source=listing')
            ->assertOk()->assertSee("#{$verified->id}")->assertDontSee("#{$none->id}");
        $this->actingAs($admin)->get('/admin/orders?payment=rejected')
            ->assertSee("#{$rejected->id}")->assertDontSee("#{$pending->id}");
        $this->actingAs($admin)->get('/admin/orders?payment=none&source=broadcast')
            ->assertSee("#{$broadcastOrder->id}")->assertDontSee("#{$none->id}");

        $this->actingAs($admin)->get('/admin/orders?status[]=pending&payment[]=verified&source[]=listing&q[]=bad')
            ->assertOk();
    }

    public function test_order_detail_shows_parties_source_totals_notes_payment_review_and_receipt(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $listing = $this->listing($seller, $this->category(), 'Thesis printing', '2.50');
        $order = $this->listingOrder($buyer, $listing, 'completed', 3, '<script>alert("note")</script> Print both sides.');
        $payment = $this->payment($order, 'verified');
        Storage::disk('local')->put($payment->receipt_path, 'fake receipt bytes');
        $order->review()->create(['rating' => 4, 'review_text' => 'Good service.']);

        $this->actingAs($admin)->get("/admin/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Arif Iskandar')->assertSee('2021000001')
            ->assertSee('Aina Sofea')->assertSee('2021000002')
            ->assertSee('RM7.50')->assertSee('3 &times; RM2.50', false)
            ->assertSee('Thesis printing')->assertSee('Payment evidence')
            ->assertSee('Open private receipt')->assertSee('Good service.')
            ->assertSee('&lt;script&gt;alert(&quot;note&quot;)&lt;/script&gt; Print both sides.', false)
            ->assertDontSee('<script>alert("note")</script>', false)
            ->assertSee('This page is read-only.')
            ->assertDontSee('UC19');

        $this->actingAs($admin)->get("/orders/{$order->id}/receipt")->assertOk();
    }

    public function test_order_without_payment_has_a_clear_empty_state(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $order = $this->listingOrder($buyer, $this->listing($seller, $this->category()));

        $this->actingAs($admin)->get("/admin/orders/{$order->id}")
            ->assertOk()->assertSee('No receipt submitted')->assertDontSee('Open private receipt');
    }

    // --- BROADCAST OVERSIGHT ---
    public function test_broadcast_filters_use_effective_expiry_not_only_stored_status(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $category = $this->category();
        $live = Broadcast::raise($buyer->student->buyer, $category->id, 'Live request');
        $lapsed = Broadcast::raise($buyer->student->buyer, $category->id, 'Lapsed active request');
        $lapsed->forceFill(['expires_at' => now()->subMinute()])->save();
        $expired = Broadcast::raise($buyer->student->buyer, $category->id, 'Marked expired request');
        $expired->forceFill(['status' => 'expired', 'expires_at' => now()->subMinutes(2)])->save();
        $closed = Broadcast::raise($buyer->student->buyer, $category->id, 'Closed request');
        $closed->forceFill(['status' => 'closed'])->save();

        $this->actingAs($admin)->get('/admin/broadcasts?status=active')
            ->assertOk()->assertSee('Live request')->assertDontSee('Lapsed active request');
        $this->actingAs($admin)->get('/admin/broadcasts?status=expired')
            ->assertSee('Lapsed active request')->assertSee('Marked expired request')->assertDontSee('Closed request');
        $this->actingAs($admin)->get('/admin/broadcasts?status=closed')
            ->assertSee('Closed request')->assertDontSee('Live request');

        $this->assertSame('active', $lapsed->fresh()->status);
        $this->assertSame('expired', $lapsed->effectiveStatus());
        $this->assertNotSame($live->id, $expired->id);
    }

    public function test_admin_can_search_broadcast_by_id_buyer_category_and_description(): void
    {
        $admin = $this->admin();
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei = $this->student('Mei Ling', '2021000002');
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');
        $first = Broadcast::raise($arif->student->buyer, $printing->id, 'Print my thesis urgently');
        Broadcast::raise($mei->student->buyer, $transport->id, 'Ride to KTM station');

        foreach (["#{$first->id}", 'Arif', 'Printing', 'thesis'] as $term) {
            $this->actingAs($admin)->get('/admin/broadcasts?q='.urlencode($term))
                ->assertOk()->assertSee('Print my thesis urgently')->assertDontSee('Ride to KTM station');
        }

        $this->actingAs($admin)->get('/admin/broadcasts?status[]=active&q[]=bad')->assertOk();
    }

    public function test_broadcast_detail_shows_every_offer_and_linked_order_lowest_first(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $aina = $this->student('Aina Sofea', '2021000002', true);
        $danish = $this->student('Danish Haikal', '2021000003', true);
        $category = $this->category();
        $this->listing($aina, $category, 'Aina printing');
        $this->listing($danish, $category, 'Danish printing');
        $broadcast = Broadcast::raise(
            $buyer->student->buyer,
            $category->id,
            '<script>alert("request")</script> Need 30 pages.',
            '5.00'
        );
        BroadcastResponse::place($broadcast, $aina->student->seller, '10.00', 'Can finish tonight.');
        $winner = BroadcastResponse::place($broadcast, $danish->student->seller, '7.00', 'Ready now.');
        $order = $winner->accept();

        $this->actingAs($admin)->get("/admin/broadcasts/{$broadcast->id}")
            ->assertOk()
            ->assertSee('Aina Sofea')->assertSee('Danish Haikal')
            ->assertSeeInOrder(['RM7.00', 'RM10.00'])
            ->assertSee('Ready now.')->assertSee('Can finish tonight.')
            ->assertSee("Converted to Order #{$order->id}")
            ->assertSee('Inspect order')
            ->assertSee('&lt;script&gt;alert(&quot;request&quot;)&lt;/script&gt; Need 30 pages.', false)
            ->assertDontSee('<script>alert("request")</script>', false)
            ->assertSee('Monitoring only')
            ->assertDontSee('Close request');
    }

    public function test_broadcast_without_responses_has_a_clear_empty_state(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $broadcast = Broadcast::raise($buyer->student->buyer, $this->category()->id);

        $this->actingAs($admin)->get("/admin/broadcasts/{$broadcast->id}")
            ->assertOk()->assertSee('No seller responses')->assertSee('The buyer did not add a description.');
    }

    public function test_malformed_ids_are_not_found_and_uc19_exposes_no_mutation_routes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/orders/not-a-number')->assertNotFound();
        $this->actingAs($admin)->get('/admin/broadcasts/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/orders/1')->assertStatus(405);
        $this->actingAs($admin)->post('/admin/broadcasts/1')->assertStatus(405);
    }
}
