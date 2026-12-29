<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Enums\UrgentRequestStatus;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC16 Create Urgent Request. */
class PostUrgentRequestTest extends TestCase
{
    use RefreshDatabase;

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
        bool $verified = true,
        bool $available = true
    ): User {
        $email = strtolower(str_replace(' ', '', $name)).'@student.uitm.edu.my';
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'password123']);
        $user->accountStatus = $verified ? 'verified' : 'suspended';
        $user->userVerifiedAt = $verified ? now() : null;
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

    private function item(User $user, Category $category, string $status = 'available'): Item
    {
        return $user->student->seller->items()->create([
            'categoryID'        => $category->categoryID,
            'itemTitle'              => $category->categoryName.' help',
            'itemDesc'        => 'Available around campus.',
            'itemPrice'              => '5.00',
            'availabilityStatus' => $status,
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
        $admin = User::create(['userName' => 'Admin', 'userEmail' => 'admin@uitm.edu.my', 'userPass' => 'password123']);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();

        $this->actingAs($admin)->get('/urgent-requests')->assertForbidden();
        $this->actingAs($admin)->get('/urgent-requests/create')->assertForbidden();
        $this->actingAs($admin)->post('/urgent-requests', ['categoryID' => $this->printing->categoryID])->assertForbidden();
    }

    public function test_the_form_shows_categories_but_no_expiry_control(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->get('/urgent-requests/create')
            ->assertOk()
            ->assertSee('Printing')
            ->assertSee('Transport')
            ->assertSee('Automatically expires after five minutes')
            ->assertDontSee('name="urgentReqExpiresAt"', false);
    }

    public function test_category_and_price_are_the_only_required_inputs(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->post('/urgent-requests', [])
            ->assertSessionHasErrors([
                'categoryID' => 'Choose the type of help you need.',
                'urgentReqCompensation' => 'Choose how much you will pay.',
            ]);

        $this->actingAs($buyer)->post('/urgent-requests', ['categoryID' => $this->printing->categoryID])
            ->assertSessionHasErrors('urgentReqCompensation');
        $this->assertDatabaseCount('urgent_requests', 0);

        $this->actingAs($buyer)->post('/urgent-requests', ['categoryID' => $this->printing->categoryID, 'urgentReqCompensation' => '3'])
            ->assertRedirect();

        $urgentRequest = UrgentRequest::firstOrFail();
        $this->assertNull($urgentRequest->urgentReqDesc);
        $this->assertSame('3.00', $urgentRequest->urgentReqCompensation);
    }

    public function test_invalid_input_is_rejected_without_creating_a_urgent_request(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->post('/urgent-requests', [
            'categoryID' => ['not', 'an', 'urgentReqID'],
            'urgentReqDesc' => str_repeat('x', 1001),
            'urgentReqCompensation' => '1.999',
        ])->assertSessionHasErrors(['categoryID', 'urgentReqDesc', 'urgentReqCompensation']);

        $this->assertDatabaseCount('urgent_requests', 0);
    }

    // --- POSTING AND ROUTING ---
    public function test_posting_sets_owner_status_and_five_minute_expiry_on_the_server(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $other = $this->student('Mei Ling', '2021000002');

        $response = $this->actingAs($buyer)->post('/urgent-requests', [
            'categoryID' => $this->transport->categoryID,
            'urgentReqDesc' => 'Need a ride to KTM now.',
            'urgentReqCompensation' => '12.50',
            // These are deliberately ignored: the client owns none of them.
            'buyerID' => $other->userID,
            'urgentReqStatus' => 'accepted',
            'urgentReqExpiresAt' => now()->addDay()->toDateTimeString(),
        ]);

        $urgentRequest = UrgentRequest::firstOrFail();
        $response->assertRedirect(route('urgent-requests.show', $urgentRequest));
        $this->assertSame($buyer->userID, $urgentRequest->buyerID);
        $this->assertSame('active', $urgentRequest->urgentReqStatus);
        $this->assertSame('12.50', $urgentRequest->urgentReqCompensation);
        $this->assertGreaterThanOrEqual(295, now()->diffInSeconds($urgentRequest->urgentReqExpiresAt, false));
        $this->assertLessThanOrEqual(300, now()->diffInSeconds($urgentRequest->urgentReqExpiresAt, false));
    }

    public function test_a_seller_only_student_must_turn_buying_on_before_posting(): void
    {
        // Buy / Sell / Both (19 December 2026): posting no longer makes a
        // student a buyer silently; a seller-only student is sent to Profile.
        $student = $this->student('Farah Nadia', '2021000003', buyer: false, seller: true);
        $student->student->seller->update(['qrCodePath' => 'qr/farah.png']);

        $this->actingAs($student)->get('/urgent-requests')->assertOk();

        $this->actingAs($student)->post('/urgent-requests', ['categoryID' => $this->printing->categoryID, 'urgentReqCompensation' => '5.00'])
            ->assertRedirect('/profile')
            ->assertSessionHas('problem', 'Turn on buying in your profile to post an urgent request.');
        $this->assertFalse($student->student->refresh()->isBuyer());
        $this->assertSame(0, UrgentRequest::count());
    }

    // --- MATCHING SELLERS ---
    public function test_only_matching_available_verified_sellers_are_targeted(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001', seller: true);
        $this->item($buyer, $this->printing); // Self must be excluded.

        $matching = $this->student('Aina Sofea', '2021000002', seller: true);
        $this->item($matching, $this->printing);

        $optedOut = $this->student('Farah Nadia', '2021000003', seller: true, available: false);
        $this->item($optedOut, $this->printing);

        $suspended = $this->student('Suspended Seller', '2021000004', seller: true, verified: false);
        $this->item($suspended, $this->printing);

        $wrongCategory = $this->student('Mei Ling', '2021000005', seller: true);
        $this->item($wrongCategory, $this->transport);

        $pausedItem = $this->student('Danish Haikal', '2021000006', seller: true);
        $this->item($pausedItem, $this->printing, 'unavailable');

        $this->actingAs($buyer)->post('/urgent-requests', [
            'categoryID' => $this->printing->categoryID,
            'urgentReqDesc' => 'Need 20 pages printed.',
            'urgentReqCompensation' => '5.00',
        ])->assertSessionHas('status', 'Urgent request posted for five minutes. 1 matching seller can see it under Available work.');

        $urgentRequest = UrgentRequest::firstOrFail();
        $this->assertSame([$matching->userID], $urgentRequest->targetSellers()->pluck('sellerID')->all());

        $this->actingAs($matching)->get('/urgent-requests/available')
            ->assertOk()->assertSee(route('urgent-requests.accept', $urgentRequest), false);

        foreach ([$optedOut, $wrongCategory, $pausedItem] as $notTargeted) {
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

        $active = UrgentRequest::raise($arif->student->buyer, $this->printing->categoryID, '5.00', 'My active request');
        $expired = UrgentRequest::raise($arif->student->buyer, $this->printing->categoryID, '5.00', 'My expired request');
        $expired->forceFill(['urgentReqExpiresAt' => now()->subMinute()])->save();
        $closed = UrgentRequest::raise($arif->student->buyer, $this->transport->categoryID, '5.00', 'My closed request');
        $closed->markAccepted();
        UrgentRequest::raise($mei->student->buyer, $this->printing->categoryID, '5.00', 'Someone else request');

        $this->actingAs($arif)->get('/urgent-requests')
            ->assertOk()
            ->assertSee('My active request')
            ->assertDontSee('My expired request')
            ->assertDontSee('My closed request')
            ->assertDontSee('Someone else request');

        $this->actingAs($arif)->get('/urgent-requests?filter=expired')
            ->assertSee('My expired request')
            ->assertDontSee('My active request');

        $this->actingAs($arif)->get('/urgent-requests?filter=accepted')
            ->assertSee('My closed request')
            ->assertDontSee('My active request');

        $this->assertSame(UrgentRequestStatus::Active, $active->effectiveStatus());
        $this->assertSame(UrgentRequestStatus::Expired, $expired->refresh()->effectiveStatus());
    }

    public function test_a_buyer_cannot_open_another_buyers_request(): void
    {
        $arif = $this->student('Arif Iskandar', '2021000001');
        $mei  = $this->student('Mei Ling', '2021000002');
        $urgentRequest = UrgentRequest::raise($mei->student->buyer, $this->printing->categoryID, '5.00');

        $this->actingAs($arif)->get("/urgent-requests/{$urgentRequest->urgentReqID}")->assertNotFound();
        $this->actingAs($mei)->get("/urgent-requests/{$urgentRequest->urgentReqID}")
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
