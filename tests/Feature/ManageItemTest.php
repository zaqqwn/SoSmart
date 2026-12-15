<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UC18 Manage Product and Service — create, view, edit (with pause/resume), soft delete.
 */
class ManageItemTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    /** A seller with a DuitNow QR on file, so they may publish. */
    private function seller(string $name = 'Danish Haikal', string $email = 'danish@student.uitm.edu.my', string $matric = '2021334455'): User
    {
        $user = $this->student($name, $email, $matric);
        $user->student->seller()->create(['qrCodePath' => 'qr/danish.png']);

        return $user->refresh();
    }

    private function item(Seller $seller, string $title = 'Cheap Printing'): Item
    {
        return $seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => $title,
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
            'itemPriceUnit'  => 'per page',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Report Binding',
            'itemDesc' => 'Comb binding with a clear cover.',
            'pricing_mode' => 'single',
            'itemPrice'       => '3.50',
            'itemPriceUnit'  => 'per book',
        ], $overrides);
    }

    /*
    |--------------------------------------------------------------------------
    | The QR precondition
    |--------------------------------------------------------------------------
    */

    /**
     * A buyer pays by scanning the seller's QR, so an item published without
     * one could be ordered and then never paid for.
     */
    public function test_a_student_with_no_qr_is_sent_to_their_profile(): void
    {
        $user = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($user)
            ->get('/selling/create')
            ->assertRedirect('/profile')
            ->assertSessionHas('problem');
    }

    public function test_a_student_with_no_qr_cannot_post_a_item_either(): void
    {
        $user = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($user)
            ->post('/selling', $this->validPayload())
            ->assertRedirect('/profile');

        $this->assertSame(0, Item::count());
    }

    public function test_a_seller_with_a_qr_sees_the_form(): void
    {
        $this->actingAs($this->seller())
            ->get('/selling/create')
            ->assertOk()
            ->assertSee('Publish item')
            ->assertSee('Printing')
            // The photo is asked for first, with a frame for the live preview.
            ->assertSeeInOrder(['data-photo-frame', 'id="categoryID"', 'id="itemTitle"'], false)
            ->assertSee('item-photo.js', false)
            ->assertDontSee('&mdash; RM', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_can_publish_a_item(): void
    {
        $user = $this->seller();

        $this->actingAs($user)
            ->post('/selling', $this->validPayload())
            ->assertRedirect('/selling')
            ->assertSessionHas('status');

        $item = Item::firstOrFail();

        $this->assertSame('Report Binding', $item->itemTitle);
        $this->assertSame('3.50', $item->itemPrice);
        $this->assertSame($user->userID, (int) $item->sellerID);
        // The database default: a new item is live immediately.
        $this->assertTrue($item->isAvailable());
    }

    public function test_a_seller_can_publish_named_price_options(): void
    {
        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'itemTitle' => 'Transport service',
            'pricing_mode' => 'options',
            'itemPrice' => null,
            'itemPriceUnit' => 'per trip',
            'options' => [
                ['optionName' => 'UiTM to Melaka Sentral', 'optionPrice' => '40.00'],
                ['optionName' => 'UiTM to Merlimau', 'optionPrice' => '10.00'],
            ],
        ]))->assertRedirect('/selling');

        $item = Item::with('options')->firstOrFail();

        $this->assertSame('10.00', $item->itemPrice);
        $this->assertSame(
            ['UiTM to Melaka Sentral', 'UiTM to Merlimau'],
            $item->options->pluck('optionName')->all()
        );
        $this->assertSame(['40.00', '10.00'], $item->options->pluck('optionPrice')->all());
    }

    public function test_multiple_pricing_needs_two_distinct_valid_choices(): void
    {
        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [['optionName' => 'Only choice', 'optionPrice' => '5.00']],
        ]))->assertSessionHasErrors('options');

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [
                ['optionName' => 'Same route', 'optionPrice' => '5.00'],
                ['optionName' => 'same route', 'optionPrice' => '6.00'],
            ],
        ]))->assertSessionHasErrors('options.1.optionName');

        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('item_options', 0);
    }

    /**
     * sellerID is never fillable — items are created through the seller
     * relation, so the owner comes from the session, not the request.
     */
    public function test_a_seller_id_posted_in_the_request_is_ignored(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->actingAs($danish)->post('/selling', $this->validPayload([
            'sellerID'           => $mei->userID,
            'availabilityStatus' => 'unavailable',
        ]));

        $item = Item::firstOrFail();

        $this->assertSame($danish->userID, (int) $item->sellerID);
        // availabilityStatus is not fillable either, so it kept its default.
        $this->assertTrue($item->isAvailable());
    }

    public function test_a_item_needs_a_title_description_price_and_category(): void
    {
        $user = $this->seller();

        $this->actingAs($user)
            ->post('/selling', [])
            ->assertSessionHasErrors(['categoryID', 'itemTitle', 'itemDesc', 'itemPrice']);

        $this->assertSame(0, Item::count());
    }

    public function test_a_price_must_be_within_range(): void
    {
        $user = $this->seller();

        foreach (['0', '-5', '10000'] as $bad) {
            $this->actingAs($user)
                ->post('/selling', $this->validPayload(['itemPrice' => $bad]))
                ->assertSessionHasErrors('itemPrice');
        }

        $this->assertSame(0, Item::count());
    }

    public function test_a_category_that_does_not_exist_is_rejected(): void
    {
        $this->actingAs($this->seller())
            ->post('/selling', $this->validPayload(['categoryID' => 9999]))
            ->assertSessionHasErrors('categoryID');
    }

    public function test_a_photo_can_be_uploaded_with_a_item(): void
    {
        Storage::fake('public');

        $this->actingAs($this->seller())->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('binding.png', 600, 400),
        ]));

        $item = Item::firstOrFail();

        $this->assertStringStartsWith('items/', $item->itemImage);
        Storage::disk('public')->assertExists($item->itemImage);
    }

    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_can_edit_their_own_item(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);

        $this->actingAs($user)
            ->post("/selling/{$item->itemID}", $this->validPayload([
                'itemTitle' => 'Cheaper Printing',
                'itemPrice' => '0.08',
            ]))
            ->assertRedirect('/selling');

        $item->refresh();

        $this->assertSame('Cheaper Printing', $item->itemTitle);
        $this->assertSame('0.08', $item->itemPrice);
    }

    public function test_editing_replaces_options_and_can_return_to_one_price(): void
    {
        $user = $this->seller();
        $item = $this->item($user->student->seller);
        $item->options()->createMany([
            ['optionName' => 'Old A', 'optionPrice' => '5.00'],
            ['optionName' => 'Old B', 'optionPrice' => '8.00'],
        ]);

        $this->actingAs($user)->post("/selling/{$item->itemID}", $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [
                ['optionName' => 'New A', 'optionPrice' => '12.00'],
                ['optionName' => 'New B', 'optionPrice' => '9.00'],
            ],
        ]));

        $this->assertSame('9.00', $item->fresh()->itemPrice);
        $this->assertSame(['New A', 'New B'], $item->options()->pluck('optionName')->all());

        $this->actingAs($user)->post("/selling/{$item->itemID}", $this->validPayload([
            'pricing_mode' => 'single',
            'itemPrice' => '7.50',
        ]));

        $this->assertSame('7.50', $item->fresh()->itemPrice);
        $this->assertDatabaseCount('item_options', 0);
    }

    /** Editing without choosing a new file must not wipe the existing photo. */
    public function test_editing_without_a_new_photo_keeps_the_old_one(): void
    {
        Storage::fake('public');

        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('first.png', 600, 400),
        ]));

        $item  = Item::firstOrFail();
        $original = $item->itemImage;

        $this->actingAs($user)->post("/selling/{$item->itemID}", $this->validPayload([
            'itemTitle' => 'Renamed',
        ]));

        $item->refresh();

        $this->assertSame('Renamed', $item->itemTitle);
        $this->assertSame($original, $item->itemImage);
        Storage::disk('public')->assertExists($original);
    }

    public function test_replacing_a_photo_deletes_the_old_file(): void
    {
        Storage::fake('public');

        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('first.png', 600, 400),
        ]));

        $item = Item::firstOrFail();
        $first   = $item->itemImage;

        $this->actingAs($user)->post("/selling/{$item->itemID}", $this->validPayload([
            'image' => UploadedFile::fake()->image('second.png', 600, 400),
        ]));

        $second = $item->refresh()->itemImage;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    /*
    |--------------------------------------------------------------------------
    | Ownership
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_cannot_edit_another_sellers_item(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->item($mei->student->seller, 'Campus Ride');

        $this->actingAs($danish)->get("/selling/{$theirs->itemID}/edit")->assertNotFound();

        $this->actingAs($danish)
            ->post("/selling/{$theirs->itemID}", $this->validPayload(['itemTitle' => 'Hijacked']))
            ->assertNotFound();

        $this->assertSame('Campus Ride', $theirs->refresh()->itemTitle);
    }

    public function test_a_seller_cannot_delete_or_pause_another_sellers_item(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->item($mei->student->seller);

        $this->actingAs($danish)->post("/selling/{$theirs->itemID}/toggle")->assertNotFound();
        $this->actingAs($danish)->post("/selling/{$theirs->itemID}/delete")->assertNotFound();

        $this->assertSame(1, Item::count());
        $this->assertTrue($theirs->refresh()->isAvailable());
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle and delete
    |--------------------------------------------------------------------------
    */

    public function test_a_item_can_be_paused_and_resumed(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);

        $this->actingAs($user)->post("/selling/{$item->itemID}/toggle");
        $this->assertFalse($item->refresh()->isAvailable());

        $this->actingAs($user)->post("/selling/{$item->itemID}/toggle");
        $this->assertTrue($item->refresh()->isAvailable());
    }

    /** Pause/Resume moved from the Selling list into the edit page. */
    public function test_pause_and_resume_are_on_the_edit_page_not_the_list(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);
        $toggleUrl = route('selling.toggle', $item);

        $this->actingAs($user)->get('/selling')
            ->assertOk()
            ->assertDontSee($toggleUrl, false)
            ->assertDontSee('Pause item');

        $this->actingAs($user)->get("/selling/{$item->itemID}/edit")
            ->assertOk()
            ->assertSee($toggleUrl, false)
            ->assertSee('Live')
            ->assertSee('Pause item');

        $this->actingAs($user)->post("/selling/{$item->itemID}/toggle")
            ->assertSessionHas('status');

        $this->actingAs($user)->get("/selling/{$item->itemID}/edit")
            ->assertSee('Paused')
            ->assertSee('Resume item');
    }

    public function test_the_edit_page_offers_a_themed_delete_dialog_even_with_orders(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $item = $this->item($seller->student->seller);
        Order::fromItem($buyer->student->buyer, $item, 1);

        $this->actingAs($seller)->get("/selling/{$item->itemID}/edit")
            ->assertOk()
            ->assertSee('data-dialog="deleteItem'.$item->itemID.'"', false)
            ->assertSee(route('selling.destroy', $item), false)
            ->assertSee('modal.js', false)
            ->assertDontSee('Has orders')
            ->assertDontSee('confirm(', false);

        // The My items rows carry Edit only; Delete is not repeated per row.
        $this->actingAs($seller)->get('/selling')
            ->assertOk()
            ->assertSee(route('selling.edit', $item), false)
            ->assertDontSee('data-dialog="deleteItem', false);
    }

    public function test_deleting_a_item_is_a_soft_delete(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);

        $this->actingAs($user)
            ->post("/selling/{$item->itemID}/delete")
            ->assertRedirect(route('selling.index'))
            ->assertSessionHas('status');

        $this->assertSame(0, Item::count());
        $this->assertSame(1, Item::withTrashed()->count());
        $this->assertNotNull(Item::withTrashed()->find($item->itemID)->itemDeletedAt);

        // The flash message still names the title, so check for the card's own link.
        $this->actingAs($user)->get('/selling')->assertDontSee(route('selling.edit', $item), false);
    }

    /**
     * orders.itemID is RESTRICT, so a hard delete was refused once a
     * item had sold. The soft delete keeps the row, so it is allowed and
     * the order still shows what was bought.
     */
    public function test_a_item_with_orders_can_be_deleted_and_the_order_keeps_its_record(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $item = $this->item($seller->student->seller);
        $order = Order::fromItem($buyer->student->buyer, $item, 10);

        $this->actingAs($seller)
            ->post("/selling/{$item->itemID}/delete")
            ->assertSessionHas('status');

        $this->assertSoftDeleted($item);
        $this->assertSame('Cheap Printing', $order->fresh()->item->itemTitle);

        $this->actingAs($buyer)->get("/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Cheap Printing');
        $this->actingAs($seller)->get("/selling/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Cheap Printing');
    }

    public function test_a_deleted_item_disappears_from_the_marketplace(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $item = $this->item($seller->student->seller);

        $this->actingAs($seller)->post("/selling/{$item->itemID}/delete");

        $this->actingAs($buyer)->get('/browse')->assertOk()->assertDontSee(route('items.show', $item), false);
        $this->actingAs($buyer)->get("/items/{$item->itemID}")->assertNotFound();
        // Ordering explains the withdrawal instead of a bare 404 (a buyer may
        // still have the form open from before the Delete).
        $this->actingAs($buyer)->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', 'That item was withdrawn while you were ordering. Nothing has been charged.');
        $this->assertSame(0, Order::count());
    }

    public function test_a_deleted_item_cannot_be_edited_resumed_or_deleted_again(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);
        $this->actingAs($user)->post("/selling/{$item->itemID}/delete");

        $this->actingAs($user)->get("/selling/{$item->itemID}/edit")->assertNotFound();
        $this->actingAs($user)->post("/selling/{$item->itemID}", $this->validPayload())->assertNotFound();
        $this->actingAs($user)->post("/selling/{$item->itemID}/toggle")->assertNotFound();
        $this->actingAs($user)->post("/selling/{$item->itemID}/delete")->assertNotFound();

        $this->assertSame('Cheap Printing', Item::withTrashed()->find($item->itemID)->itemTitle);
    }

    public function test_a_deleted_item_no_longer_matches_urgent_requests(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $item = $this->item($seller->student->seller);

        $this->actingAs($seller)->post("/selling/{$item->itemID}/delete");

        $urgentRequest = \App\Models\UrgentRequest::raise($buyer->student->buyer, $this->printing->categoryID, '5.00', 'Need printing');
        $this->assertFalse($urgentRequest->targetSellers()->exists());
    }

    /** The deleted row still references the category, so the category stays protected. */
    public function test_a_category_holding_only_deleted_items_stays_protected(): void
    {
        $user    = $this->seller();
        $item = $this->item($user->student->seller);
        $this->actingAs($user)->post("/selling/{$item->itemID}/delete");

        $this->assertTrue($this->printing->items()->exists());
    }

    /*
    |--------------------------------------------------------------------------
    | The list
    |--------------------------------------------------------------------------
    */

    public function test_the_list_shows_only_your_own_items(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->item($danish->student->seller, 'Cheap Printing');
        $this->item($mei->student->seller, 'Campus Ride');

        $this->actingAs($danish)
            ->get('/selling')
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertDontSee('Campus Ride');
    }

    public function test_a_student_who_has_never_sold_sees_an_explanation(): void
    {
        $user = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($user)
            ->get('/selling')
            ->assertOk()
            ->assertSee('You have not listed anything yet');
    }

    public function test_a_visitor_who_is_not_logged_in_is_sent_to_login(): void
    {
        $this->get('/selling')->assertRedirect('/login');
    }
}
