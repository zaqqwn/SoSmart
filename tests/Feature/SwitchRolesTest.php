<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\UrgentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Buy / Sell / Both (19 December 2026). A student is always a buyer, a seller
 * or both, chosen at registration and switchable on the profile, without
 * walking away from an unfinished order.
 */
class SwitchRolesTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
    }

    /** $roles: 'buy', 'sell' (with QR), 'sell-no-qr', 'both' (seller has QR). */
    private function student(string $roles, string $matric = '2021456789', string $name = 'Aina Sofea'): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $matric.'@student.uitm.edu.my', 'userPass' => 'secret1234']);
        $user->accountStatus  = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $student = $user->student()->create(['matricNo' => $matric]);

        if (in_array($roles, ['buy', 'both'], true)) {
            $student->buyer()->create([]);
        }
        if (in_array($roles, ['sell', 'both'], true)) {
            $student->seller()->create(['qrCodePath' => 'qr/test.png']);
        }
        if ($roles === 'sell-no-qr') {
            $student->seller()->create([]);
        }

        return $user->fresh();
    }

    private function item(User $seller): Item
    {
        return $seller->student->seller->items()->create([
            'categoryID'    => $this->printing->categoryID,
            'itemTitle'     => 'Cheap Printing',
            'itemDesc'      => 'Black and white A4.',
            'itemPrice'     => '0.10',
            'itemPriceUnit' => 'per page',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Setting up selling after registration
    |--------------------------------------------------------------------------
    */

    public function test_sell_only_without_qr_is_sent_to_setup_after_login(): void
    {
        $user = $this->student('sell-no-qr');

        $this->post('/login', ['loginID' => '2021456789', 'userPass' => 'secret1234']);
        $this->get('/browse')->assertRedirect('/setup/selling');
        $this->get('/setup/selling')->assertOk()->assertSee('DuitNow QR');
        $this->assertAuthenticatedAs($user);
    }

    public function test_uploading_qr_on_setup_finishes_selling_setup(): void
    {
        $user = $this->student('sell-no-qr');

        $this->actingAs($user)->post('/setup/selling', [
            'qr_code' => UploadedFile::fake()->image('duitnow.png', 300, 300),
        ])->assertRedirect('/selling');

        $this->assertNotNull($user->student->fresh()->seller->qrCodePath);
        $this->get('/browse')->assertOk();
    }

    public function test_buy_instead_creates_buyer(): void
    {
        $user = $this->student('sell-no-qr');

        $this->actingAs($user)->post('/setup/selling/buy-instead')->assertRedirect('/browse');

        $this->assertNotNull($user->student->fresh()->activeBuyer());
        $this->get('/browse')->assertOk();
    }

    public function test_both_can_skip_selling_setup(): void
    {
        $user = $this->student('buy');
        $user->student->seller()->create([]);

        // A buyer is already set up, so the QR step is offered, not forced.
        $this->actingAs($user)->get('/browse')->assertOk();
        $this->get('/setup/selling')->assertOk()->assertSee('Skip for now');
    }

    /*
    |--------------------------------------------------------------------------
    | The two switches
    |--------------------------------------------------------------------------
    */

    public function test_cannot_turn_off_last_role(): void
    {
        $user = $this->student('buy');

        $this->actingAs($user)->post('/profile/roles/buying')
            ->assertSessionHas('problem', 'You need to keep buying or selling on.');

        $this->assertTrue($user->student->fresh()->buyer->buyerActive);
    }

    public function test_cannot_stop_selling_with_open_order(): void
    {
        $seller = $this->student('both');
        $buyer  = $this->student('buy', '2022998877', 'Arif Iskandar');
        Order::fromItem($buyer->student->buyer, $this->item($seller));

        $this->actingAs($seller)->post('/profile/roles/selling')
            ->assertSessionHas('problem', 'Finish your open orders as a seller first.');

        $this->assertTrue($seller->student->fresh()->seller->sellerActive);
    }

    public function test_cannot_stop_buying_with_open_order(): void
    {
        $seller = $this->student('sell', '2022998877', 'Danish Haikal');
        $buyer  = $this->student('both');
        Order::fromItem($buyer->student->buyer, $this->item($seller));

        $this->actingAs($buyer)->post('/profile/roles/buying')
            ->assertSessionHas('problem', 'Finish your open orders as a buyer first.');
    }

    public function test_cannot_stop_buying_with_live_request(): void
    {
        $user = $this->student('both');
        UrgentRequest::raise($user->student->buyer, $this->printing->categoryID, '5.00');

        $this->actingAs($user)->post('/profile/roles/buying')
            ->assertSessionHas('problem', 'Wait for your urgent request to end first.');

        $this->assertTrue($user->student->fresh()->buyer->buyerActive);
    }

    public function test_stopping_selling_hides_items_and_urgent_work(): void
    {
        $seller = $this->student('both');
        $item   = $this->item($seller);
        $buyer  = $this->student('buy', '2022998877', 'Arif Iskandar');
        $request = UrgentRequest::raise($buyer->student->buyer, $this->printing->categoryID, '5.00');

        $this->actingAs($seller)->post('/profile/roles/selling')->assertSessionHas('status');

        $sellerRow = $seller->student->fresh()->seller;
        $this->assertFalse($sellerRow->sellerActive);
        $this->assertSame(0, Item::available()->count());
        $this->assertSame(0, UrgentRequest::matchingSeller($sellerRow)->count());
        $this->assertFalse($request->matchesSeller($sellerRow->sellerID));
        $this->assertSame(Item::REFUSED_SELLER_UNAVAILABLE, $item->fresh()->orderRefusalFor($buyer->userID));

        $this->actingAs($buyer)->post("/items/{$item->itemID}/order", ['orderQuantity' => 1]);
        $this->assertSame(0, Order::count());
    }

    public function test_starting_selling_again_brings_items_back(): void
    {
        $seller = $this->student('both');
        $this->item($seller);

        $this->actingAs($seller)->post('/profile/roles/selling');
        $this->post('/profile/roles/selling')->assertSessionHas('status');

        $this->assertTrue($seller->student->fresh()->seller->sellerActive);
        $this->assertSame(1, Item::available()->count());
    }

    public function test_stopped_seller_cannot_list_a_new_item(): void
    {
        $seller = $this->student('both');
        $this->actingAs($seller)->post('/profile/roles/selling');

        $this->get('/selling/create')->assertRedirect('/profile');
    }

    public function test_sell_only_student_cannot_order(): void
    {
        $seller = $this->student('sell', '2022998877', 'Danish Haikal');
        $item   = $this->item($seller);
        $sellOnly = $this->student('sell');

        $this->actingAs($sellOnly)->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertSessionHas('problem', 'Turn on buying in your profile to order.');

        $this->assertSame(0, Order::count());
        $this->assertNull($sellOnly->student->fresh()->buyer);
    }

    public function test_sell_only_student_cannot_post_urgent_request(): void
    {
        $this->actingAs($this->student('sell'))
            ->get('/urgent-requests/create')
            ->assertRedirect('/profile');
    }

    public function test_start_buying_lets_seller_order(): void
    {
        $seller   = $this->student('sell', '2022998877', 'Danish Haikal');
        $item     = $this->item($seller);
        $sellOnly = $this->student('sell');

        $this->actingAs($sellOnly)->post('/profile/roles/buying')->assertSessionHas('status');
        $this->post("/items/{$item->itemID}/order", ['orderQuantity' => 1]);

        $this->assertSame(1, Order::count());
    }

    public function test_seller_can_stop_buying(): void
    {
        $user = $this->student('both');

        $this->actingAs($user)->post('/profile/roles/buying')->assertSessionHas('status');

        $this->assertFalse($user->student->fresh()->buyer->buyerActive);
        $this->assertNull($user->student->fresh()->activeBuyer());
    }

    public function test_inactive_seller_can_still_view_past_orders(): void
    {
        $seller = $this->student('both');
        $buyer  = $this->student('buy', '2022998877', 'Arif Iskandar');
        $order  = Order::fromItem($buyer->student->buyer, $this->item($seller));
        $order->forceFill(['orderStatus' => 'completed'])->save();

        $this->actingAs($seller)->post('/profile/roles/selling')->assertSessionHas('status');

        $this->get('/selling/orders')->assertOk();
        $this->get("/selling/orders/{$order->orderID}")->assertOk();
    }

    public function test_profile_shows_both_switches(): void
    {
        $this->actingAs($this->student('both'))->get('/profile')
            ->assertOk()
            ->assertSee('Stop buying')
            ->assertSee('Stop selling');
    }

    public function test_item_page_tells_a_seller_only_student_buying_is_off(): void
    {
        $seller = $this->student('sell', '2022998877', 'Danish Haikal');
        $item   = $this->item($seller);

        $this->actingAs($this->student('sell'))->get("/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('Buying is off')
            ->assertDontSee('Order details');
    }
}
