<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Enums\UrgentRequestStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** UC25 View Dashboard, UC32 View Order and Payment, UC33 View Urgent Request Details. */
class MonitorTransactionsTest extends TestCase
{
    use RefreshDatabase;

    // --- FIXTURES ---
    private function admin(): User
    {
        $user = User::create([
            'userName' => 'Encik Rahman',
            'userEmail' => 'rahman@uitm.edu.my',
            'userPass' => 'password123',
        ]);
        $user->role = 'admin';
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $user->admin()->create(['staffID' => 'STAFF001']);

        return $user->refresh();
    }

    private function student(string $name, string $matric, bool $seller = false): User
    {
        $user = User::create([
            'userName' => $name,
            'userEmail' => $matric.'@student.uitm.edu.my',
            'userPass' => 'password123',
        ]);
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);
        if ($seller) {
            $student->seller()->create(['isAvailable' => true]);
        }

        return $user->refresh();
    }

    private function category(string $name = 'Printing', string $slug = 'printing'): Category
    {
        return Category::create([
            'categoryName' => $name,
            'categorySlug' => $slug,
            'categoryIcon' => $slug === 'transport' ? 'car' : 'print',
            'categoryType' => 'service',
        ]);
    }

    private function item(
        User $seller,
        Category $category,
        string $title = 'Fast printing',
        string $price = '2.50'
    ): Item {
        return $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle' => $title,
            'itemDesc' => 'Reliable campus service.',
            'itemPrice' => $price,
            'itemPriceUnit' => 'per job',
            'availabilityStatus' => 'available',
        ])->refresh();
    }

    private function itemOrder(
        User $buyer,
        Item $item,
        string $status = 'pending',
        int $quantity = 1,
        ?string $notes = null
    ): Order {
        $order = Order::fromItem($buyer->student->buyer, $item, $quantity, $notes);
        $order->orderStatus = $status;
        if (in_array($status, ['delivered', 'completed'], true)) {
            $order->orderDeliveredAt = now();
        }
        $order->save();

        return $order->refresh();
    }

    private function payment(Order $order, string $status): Payment
    {
        $payment = $order->payment()->create(['receiptPath' => "receipts/order-{$order->orderID}.jpg"]);
        $payment->paymentStatus = $status;
        $payment->paymentVerifiedAt = $status === 'verified' ? now() : null;
        $payment->save();

        return $payment->refresh();
    }

    // --- ADMIN GATE AND DASHBOARD ---
    public function test_uc19_pages_require_an_administrator(): void
    {
        $student = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $order = $this->itemOrder($student, $this->item($seller, $category));
        $urgentRequest = UrgentRequest::raise($student->student->buyer, $category->categoryID, '5.00');

        foreach (['/admin', '/admin/orders', "/admin/orders/{$order->orderID}", '/admin/urgent-requests', "/admin/urgent-requests/{$urgentRequest->urgentReqID}"] as $uri) {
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
        $item = $this->item($seller, $category);

        $open = $this->itemOrder($buyer, $item, 'pending', 2);       // RM5.00
        $paid = $this->itemOrder($buyer, $item, 'in_progress', 1);  // RM2.50
        $this->payment($paid, 'verified');
        $this->itemOrder($buyer, $item, 'cancelled', 4);            // excluded RM10.00
        $done = $this->itemOrder($buyer, $item, 'completed', 2);    // the only transaction, RM5.00
        $done->review()->create(['reviewRating' => 4, 'reviewDesc' => 'Good service.']);
        $urgentRequest = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Urgent printing');

        $before = [Order::count(), Payment::count(), UrgentRequest::count()];

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Total users')
            ->assertSee('Total products and services')
            ->assertSee('Total orders')
            ->assertSee('2 still in progress')
            ->assertSee('Total transactions')
            ->assertSee('Completed orders worth RM5.00')
            ->assertSee('4.0 <small>(1 review)</small>', false)
            ->assertSee('Sold by Aina Sofea')
            ->assertSee('Top 3 sellers')
            ->assertSee('Top 3 products and services')
            ->assertSee('Orders in the last 14 days')
            ->assertSee('Orders by status')
            ->assertSee('1 active')
            ->assertSee("#{$open->orderID}")
            ->assertSee("#{$urgentRequest->urgentReqID}")
            ->assertSee('Monitoring only')
            ->assertSee('Orders &amp; payments', false);

        $this->assertSame($before, [Order::count(), Payment::count(), UrgentRequest::count()]);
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
        $printing = $this->item($aina, $category, 'Thesis printing');
        $binding = $this->item($danish, $category, 'Report binding');
        $first = $this->itemOrder($arif, $printing);
        $second = $this->itemOrder($mei, $binding);

        foreach (["#{$first->orderID}", 'Arif', '2021000001', 'Aina', 'Thesis'] as $term) {
            $this->actingAs($admin)->get('/admin/orders?q='.urlencode($term))
                ->assertOk()->assertSee('Thesis printing')->assertDontSee('Report binding');
        }

        $this->actingAs($admin)->get('/admin/orders?q=Report')
            ->assertSee('Report binding')->assertDontSee('Thesis printing');
        $this->assertNotSame($first->orderID, $second->orderID);
    }

    public function test_order_status_payment_and_source_filters_work_together(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $item = $this->item($seller, $category, 'Item source');

        $none = $this->itemOrder($buyer, $item, 'pending');
        $pending = $this->itemOrder($buyer, $item, 'accepted');
        $this->payment($pending, 'pending');
        $verified = $this->itemOrder($buyer, $item, 'in_progress');
        $this->payment($verified, 'verified');
        $rejected = $this->itemOrder($buyer, $item, 'accepted');
        $this->payment($rejected, 'rejected');

        $urgentRequest = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Urgent report');
        $urgentRequestOrder = $urgentRequest->acceptBy($seller->student->seller);

        $this->actingAs($admin)->get('/admin/orders?status=in_progress&payment=verified&source=item')
            ->assertOk()->assertSee("#{$verified->orderID}")->assertDontSee("#{$none->orderID}");
        $this->actingAs($admin)->get('/admin/orders?payment=rejected')
            ->assertSee("#{$rejected->orderID}")->assertDontSee("#{$pending->orderID}");
        $this->actingAs($admin)->get('/admin/orders?payment=none&source=urgent-request')
            ->assertSee("#{$urgentRequestOrder->orderID}")->assertDontSee("#{$none->orderID}");

        $this->actingAs($admin)->get('/admin/orders?status[]=pending&payment[]=verified&source[]=item&q[]=bad')
            ->assertOk();
    }

    public function test_order_detail_shows_parties_source_totals_notes_payment_review_and_receipt(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $item = $this->item($seller, $this->category(), 'Thesis printing', '2.50');
        $order = $this->itemOrder($buyer, $item, 'completed', 3, '<script>alert("note")</script> Print both sides.');
        $payment = $this->payment($order, 'verified');
        Storage::disk('local')->put($payment->receiptPath, 'fake receipt bytes');
        $order->review()->create(['reviewRating' => 4, 'reviewDesc' => 'Good service.']);

        $this->actingAs($admin)->get("/admin/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Arif Iskandar')->assertSee('2021000001')
            ->assertSee('Aina Sofea')->assertSee('2021000002')
            ->assertSee('RM7.50')->assertSee('3 &times; RM2.50', false)
            ->assertSee('Thesis printing')->assertSee('Payment evidence')
            ->assertSee('Open private receipt')->assertSee('Good service.')
            ->assertSee('&lt;script&gt;alert(&quot;note&quot;)&lt;/script&gt; Print both sides.', false)
            ->assertDontSee('<script>alert("note")</script>', false)
            ->assertSee('This page is read-only.')
            ->assertDontSee('UC23');

        $this->actingAs($admin)->get("/orders/{$order->orderID}/receipt")->assertOk();
    }

    public function test_order_without_payment_has_a_clear_empty_state(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $order = $this->itemOrder($buyer, $this->item($seller, $this->category()));

        $this->actingAs($admin)->get("/admin/orders/{$order->orderID}")
            ->assertOk()->assertSee('No receipt submitted')->assertDontSee('Open private receipt');
    }

    // --- URGENT REQUEST OVERSIGHT ---
    public function test_urgent_request_filters_use_effective_expiry_not_only_stored_status(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $category = $this->category();
        $live = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Live request');
        $lapsed = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Lapsed active request');
        $lapsed->forceFill(['urgentReqExpiresAt' => now()->subMinute()])->save();
        $expired = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Marked expired request');
        $expired->forceFill(['urgentReqStatus' => 'expired', 'urgentReqExpiresAt' => now()->subMinutes(2)])->save();
        $closed = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00', 'Closed request');
        $closed->forceFill(['urgentReqStatus' => 'accepted'])->save();

        $this->actingAs($admin)->get('/admin/urgent-requests?status=active')
            ->assertOk()->assertSee('Live request')->assertDontSee('Lapsed active request');
        $this->actingAs($admin)->get('/admin/urgent-requests?status=expired')
            ->assertSee('Lapsed active request')->assertSee('Marked expired request')->assertDontSee('Closed request');
        $this->actingAs($admin)->get('/admin/urgent-requests?status=accepted')
            ->assertSee('Closed request')->assertDontSee('Live request');

        $this->assertSame('active', $lapsed->fresh()->urgentReqStatus);
        $this->assertSame(UrgentRequestStatus::Expired, $lapsed->effectiveStatus());
        $this->assertNotSame($live->urgentReqID, $expired->urgentReqID);
    }

    public function test_admin_can_search_urgent_request_by_id_buyer_category_and_description(): void
    {
        $admin = $this->admin();
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei = $this->student('Mei Ling', '2021000002');
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');
        $first = UrgentRequest::raise($arif->student->buyer, $printing->categoryID, '5.00', 'Print my thesis urgently');
        UrgentRequest::raise($mei->student->buyer, $transport->categoryID, '5.00', 'Ride to KTM station');

        foreach (["#{$first->urgentReqID}", 'Arif', 'Printing', 'thesis'] as $term) {
            $this->actingAs($admin)->get('/admin/urgent-requests?q='.urlencode($term))
                ->assertOk()->assertSee('Print my thesis urgently')->assertDontSee('Ride to KTM station');
        }

        $this->actingAs($admin)->get('/admin/urgent-requests?status[]=active&q[]=bad')->assertOk();
    }

    public function test_urgent_request_detail_shows_the_accepting_seller_and_linked_order(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $danish = $this->student('Danish Haikal', '2021000003', true);
        $category = $this->category();
        $this->item($danish, $category, 'Danish printing');
        $urgentRequest = UrgentRequest::raise(
            $buyer->student->buyer,
            $category->categoryID,
            '7.00',
            '<script>alert("request")</script> Need 30 pages.'
        );
        $order = $urgentRequest->acceptBy($danish->student->seller);

        $this->actingAs($admin)->get("/admin/urgent-requests/{$urgentRequest->urgentReqID}")
            ->assertOk()
            ->assertSee("Accepted by Danish Haikal (2021000003) as Order #{$order->orderID}")
            ->assertSee('RM7.00')
            ->assertSee('Inspect order')
            ->assertSee('&lt;script&gt;alert(&quot;request&quot;)&lt;/script&gt; Need 30 pages.', false)
            ->assertDontSee('<script>alert("request")</script>', false)
            ->assertSee('Monitoring only')
            ->assertDontSee('Close request');
    }

    public function test_urgent_request_nobody_accepted_has_a_clear_empty_state(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $urgentRequest = UrgentRequest::raise($buyer->student->buyer, $this->category()->categoryID, '5.00');

        $this->actingAs($admin)->get("/admin/urgent-requests/{$urgentRequest->urgentReqID}")
            ->assertOk()->assertSee('No seller accepted')
            ->assertSee('The request is still open to matching sellers.')
            ->assertSee('The buyer did not add a description.');
    }

    public function test_malformed_ids_are_not_found_and_uc19_exposes_no_mutation_routes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/orders/not-a-number')->assertNotFound();
        $this->actingAs($admin)->get('/admin/urgent-requests/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/orders/1')->assertStatus(405);
        $this->actingAs($admin)->post('/admin/urgent-requests/1')->assertStatus(405);
    }
}
