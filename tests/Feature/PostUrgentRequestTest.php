<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC12 Create Urgent Request. */
class PostUrgentRequestTest extends TestCase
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
        bool $verified = true,
        bool $available = true
    ): User {
        $email = strtolower(str_replace(' ', '', $name)).'@student.uitm.edu.my';
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password123']);
        $user->account_status = $verified ? 'verified' : 'suspended';
        $user->email_verified_at = $verified ? now() : null;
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

    private function listing(User $user, Category $category, string $status = 'available'): Listing
    {
        return $user->student->seller->listings()->create([
            'category_id'        => $category->id,
            'title'              => $category->name.' help',
            'description'        => 'Available around campus.',
            'price'              => '5.00',
            'availability_status' => $status,
        ]);
    }

    // --- ACCESS AND FORM ---
    public function test_a_guest_is_sent_to_login_for_every_urgent_request_action(): void
    {
        $this->get('/urgent-requests')->assertRedirect('/login');
        $this->get('/urgent-requests/create')->assertRedirect('/login');
        $this->post('/urgent-requests')->assertRedirect('/login');
        $this->get('/urgent-requests/1')->assertRedirect('/login');
    }

    public function test_an_admin_cannot_use_the_student_urgent_request_area(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@uitm.edu.my', 'password' => 'password123']);
        $admin->role = 'admin';
        $admin->account_status = 'verified';
        $admin->email_verified_at = now();
        $admin->save();

        $this->actingAs($admin)->get('/urgent-requests')->assertForbidden();
        $this->actingAs($admin)->get('/urgent-requests/create')->assertForbidden();
        $this->actingAs($admin)->post('/urgent-requests', ['category_id' => $this->printing->id])->assertForbidden();
    }

    public function test_the_form_shows_categories_but_no_expiry_control(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->get('/urgent-requests/create')
            ->assertOk()
            ->assertSee('Printing')
            ->assertSee('Transport')
            ->assertSee('Automatically expires after five minutes')
            ->assertDontSee('name="expires_at"', false);
    }

    public function test_category_and_price_are_the_only_required_inputs(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->post('/urgent-requests', [])
            ->assertSessionHasErrors([
                'category_id' => 'Choose the type of help you need.',
                'compensation' => 'Choose how much you will pay.',
            ]);

        $this->actingAs($buyer)->post('/urgent-requests', ['category_id' => $this->printing->id])
            ->assertSessionHasErrors('compensation');
        $this->assertDatabaseCount('urgent_requests', 0);

        $this->actingAs($buyer)->post('/urgent-requests', ['category_id' => $this->printing->id, 'compensation' => '3'])
            ->assertRedirect();

        $urgentRequest = UrgentRequest::firstOrFail();
        $this->assertNull($urgentRequest->description);
        $this->assertSame('3.00', $urgentRequest->compensation);
    }

    public function test_invalid_input_is_rejected_without_creating_a_urgent_request(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->post('/urgent-requests', [
            'category_id' => ['not', 'an', 'id'],
            'description' => str_repeat('x', 1001),
            'compensation' => '1.999',
        ])->assertSessionHasErrors(['category_id', 'description', 'compensation']);

        $this->assertDatabaseCount('urgent_requests', 0);
    }

    // --- POSTING AND ROUTING ---
    public function test_posting_sets_owner_status_and_five_minute_expiry_on_the_server(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $other = $this->student('Mei Ling', '2021000002');

        $response = $this->actingAs($buyer)->post('/urgent-requests', [
            'category_id' => $this->transport->id,
            'description' => 'Need a ride to KTM now.',
            'compensation' => '12.50',
            // These are deliberately ignored: the client owns none of them.
            'buyer_id' => $other->id,
            'status' => 'closed',
            'expires_at' => now()->addDay()->toDateTimeString(),
        ]);

        $urgentRequest = UrgentRequest::firstOrFail();
        $response->assertRedirect(route('urgent-requests.show', $urgentRequest));
        $this->assertSame($buyer->id, $urgentRequest->buyer_id);
        $this->assertSame('active', $urgentRequest->status);
        $this->assertSame('12.50', $urgentRequest->compensation);
        $this->assertGreaterThanOrEqual(295, now()->diffInSeconds($urgentRequest->expires_at, false));
        $this->assertLessThanOrEqual(300, now()->diffInSeconds($urgentRequest->expires_at, false));
    }

    public function test_posting_creates_a_missing_buyer_subtype_but_viewing_does_not(): void
    {
        $student = $this->student('Farah Nadia', '2021000003', buyer: false);

        $this->actingAs($student)->get('/urgent-requests')->assertOk();
        $this->assertFalse($student->student->isBuyer());

        $this->actingAs($student)->post('/urgent-requests', ['category_id' => $this->printing->id, 'compensation' => '5.00'])
            ->assertRedirect();
        $this->assertTrue($student->student->refresh()->isBuyer());
    }

    // --- MATCHING SELLERS ---
    public function test_only_matching_available_verified_sellers_are_targeted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001', seller: true);
        $this->listing($buyer, $this->printing); // Self must be excluded.

        $matching = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->listing($matching, $this->printing);

        $optedOut = $this->student('Farah Nadia', '2021000003', seller: true, available: false);
        $this->listing($optedOut, $this->printing);

        $suspended = $this->student('Suspended Seller', '2021000004', seller: true, verified: false);
        $this->listing($suspended, $this->printing);

        $wrongCategory = $this->student('Mei Ling', '2021000005', seller: true);
        $this->listing($wrongCategory, $this->transport);

        $pausedListing = $this->student('Danish Haikal', '2021000006', seller: true);
        $this->listing($pausedListing, $this->printing, 'unavailable');

        $this->actingAs($buyer)->post('/urgent-requests', [
            'category_id' => $this->printing->id,
            'description' => 'Need 20 pages printed.',
            'compensation' => '5.00',
        ])->assertSessionHas('status', 'Urgent request posted for five minutes. 1 matching seller can see it under Available work.');

        $urgentRequest = UrgentRequest::firstOrFail();
        $this->assertSame([$matching->id], $urgentRequest->targetSellers()->pluck('seller_id')->all());

        $this->actingAs($matching)->get('/urgent-requests/available')
            ->assertOk()->assertSee(route('urgent-requests.accept', $urgentRequest), false);

        foreach ([$optedOut, $wrongCategory, $pausedListing] as $notTargeted) {
            $this->actingAs($notTargeted)->get('/urgent-requests/available')
                ->assertOk()->assertDontSee(route('urgent-requests.accept', $urgentRequest), false);
        }

        // In-app notification records no longer exist at all.
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('notifications'));
    }

    // --- OWNERSHIP AND STATUS VIEWS ---
    public function test_the_list_contains_only_the_buyers_own_requests_and_filters_by_real_expiry(): void
    {
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei  = $this->student('Mei Ling', '2021000002');

        $active = UrgentRequest::raise($arif->student->buyer, $this->printing->id, '5.00', 'My active request');
        $expired = UrgentRequest::raise($arif->student->buyer, $this->printing->id, '5.00', 'My expired request');
        $expired->forceFill(['expires_at' => now()->subMinute()])->save();
        $closed = UrgentRequest::raise($arif->student->buyer, $this->transport->id, '5.00', 'My closed request');
        $closed->close();
        UrgentRequest::raise($mei->student->buyer, $this->printing->id, '5.00', 'Someone else request');

        $this->actingAs($arif)->get('/urgent-requests')
            ->assertOk()
            ->assertSee('My active request')
            ->assertDontSee('My expired request')
            ->assertDontSee('My closed request')
            ->assertDontSee('Someone else request');

        $this->actingAs($arif)->get('/urgent-requests?filter=expired')
            ->assertSee('My expired request')
            ->assertDontSee('My active request');

        $this->actingAs($arif)->get('/urgent-requests?filter=closed')
            ->assertSee('My closed request')
            ->assertDontSee('My active request');

        $this->assertSame('active', $active->effectiveStatus());
        $this->assertSame('expired', $expired->refresh()->effectiveStatus());
    }

    public function test_a_buyer_cannot_open_another_buyers_request(): void
    {
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei  = $this->student('Mei Ling', '2021000002');
        $urgentRequest = UrgentRequest::raise($mei->student->buyer, $this->printing->id, '5.00');

        $this->actingAs($arif)->get("/urgent-requests/{$urgentRequest->id}")->assertNotFound();
        $this->actingAs($mei)->get("/urgent-requests/{$urgentRequest->id}")
            ->assertOk()
            ->assertSee('left for a seller to accept')
            ->assertSee('class="live-countdown"', false)
            ->assertSee('data-expires-at=', false);
    }

    public function test_a_malformed_urgent_request_identifier_returns_not_found(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $this->actingAs($buyer)->get('/urgent-requests/not-a-number')->assertNotFound();
    }
}
