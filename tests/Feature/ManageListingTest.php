<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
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
class ManageListingTest extends TestCase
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

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'secret1234']);
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $user->student()->create(['matric_no' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    /** A seller with a DuitNow QR on file, so they may publish. */
    private function seller(string $name = 'Danish Haikal', string $email = 'danish@student.uitm.edu.my', string $matric = '2021334455'): User
    {
        $user = $this->student($name, $email, $matric);
        $user->student->seller()->create(['qr_code_path' => 'qr/danish.png']);

        return $user->refresh();
    }

    private function listing(Seller $seller, string $title = 'Cheap Printing'): Listing
    {
        return $seller->listings()->create([
            'category_id' => $this->printing->id,
            'title'       => $title,
            'description' => 'Black and white A4.',
            'price'       => '0.10',
            'price_unit'  => 'per page',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->printing->id,
            'title'       => 'Report Binding',
            'description' => 'Comb binding with a clear cover.',
            'pricing_mode' => 'single',
            'price'       => '3.50',
            'price_unit'  => 'per book',
        ], $overrides);
    }

    /*
    |--------------------------------------------------------------------------
    | The QR precondition
    |--------------------------------------------------------------------------
    */

    /**
     * A buyer pays by scanning the seller's QR, so a listing published without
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

    public function test_a_student_with_no_qr_cannot_post_a_listing_either(): void
    {
        $user = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($user)
            ->post('/selling', $this->validPayload())
            ->assertRedirect('/profile');

        $this->assertSame(0, Listing::count());
    }

    public function test_a_seller_with_a_qr_sees_the_form(): void
    {
        $this->actingAs($this->seller())
            ->get('/selling/create')
            ->assertOk()
            ->assertSee('Publish listing')
            ->assertSee('Printing')
            // The photo is asked for first, with a frame for the live preview.
            ->assertSeeInOrder(['data-photo-frame', 'id="category_id"', 'id="title"'], false)
            ->assertSee('listing-photo.js', false)
            ->assertDontSee('&mdash; RM', false);
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_can_publish_a_listing(): void
    {
        $user = $this->seller();

        $this->actingAs($user)
            ->post('/selling', $this->validPayload())
            ->assertRedirect('/selling')
            ->assertSessionHas('status');

        $listing = Listing::firstOrFail();

        $this->assertSame('Report Binding', $listing->title);
        $this->assertSame('3.50', $listing->price);
        $this->assertSame($user->id, (int) $listing->seller_id);
        // The database default: a new listing is live immediately.
        $this->assertTrue($listing->isAvailable());
    }

    public function test_a_seller_can_publish_named_price_options(): void
    {
        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'title' => 'Transport service',
            'pricing_mode' => 'options',
            'price' => null,
            'price_unit' => 'per trip',
            'options' => [
                ['name' => 'UiTM to Melaka Sentral', 'price' => '40.00'],
                ['name' => 'UiTM to Merlimau', 'price' => '10.00'],
            ],
        ]))->assertRedirect('/selling');

        $listing = Listing::with('options')->firstOrFail();

        $this->assertSame('10.00', $listing->price);
        $this->assertSame(
            ['UiTM to Melaka Sentral', 'UiTM to Merlimau'],
            $listing->options->pluck('name')->all()
        );
        $this->assertSame(['40.00', '10.00'], $listing->options->pluck('price')->all());
    }

    public function test_multiple_pricing_needs_two_distinct_valid_choices(): void
    {
        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [['name' => 'Only choice', 'price' => '5.00']],
        ]))->assertSessionHasErrors('options');

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [
                ['name' => 'Same route', 'price' => '5.00'],
                ['name' => 'same route', 'price' => '6.00'],
            ],
        ]))->assertSessionHasErrors('options.1.name');

        $this->assertDatabaseCount('listings', 0);
        $this->assertDatabaseCount('listing_options', 0);
    }

    /**
     * seller_id is never fillable — listings are created through the seller
     * relation, so the owner comes from the session, not the request.
     */
    public function test_a_seller_id_posted_in_the_request_is_ignored(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->actingAs($danish)->post('/selling', $this->validPayload([
            'seller_id'           => $mei->id,
            'availability_status' => 'unavailable',
        ]));

        $listing = Listing::firstOrFail();

        $this->assertSame($danish->id, (int) $listing->seller_id);
        // availability_status is not fillable either, so it kept its default.
        $this->assertTrue($listing->isAvailable());
    }

    public function test_a_listing_needs_a_title_description_price_and_category(): void
    {
        $user = $this->seller();

        $this->actingAs($user)
            ->post('/selling', [])
            ->assertSessionHasErrors(['category_id', 'title', 'description', 'price']);

        $this->assertSame(0, Listing::count());
    }

    public function test_a_price_must_be_within_range(): void
    {
        $user = $this->seller();

        foreach (['0', '-5', '10000'] as $bad) {
            $this->actingAs($user)
                ->post('/selling', $this->validPayload(['price' => $bad]))
                ->assertSessionHasErrors('price');
        }

        $this->assertSame(0, Listing::count());
    }

    public function test_a_category_that_does_not_exist_is_rejected(): void
    {
        $this->actingAs($this->seller())
            ->post('/selling', $this->validPayload(['category_id' => 9999]))
            ->assertSessionHasErrors('category_id');
    }

    public function test_a_photo_can_be_uploaded_with_a_listing(): void
    {
        Storage::fake('public');

        $this->actingAs($this->seller())->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('binding.png', 600, 400),
        ]));

        $listing = Listing::firstOrFail();

        $this->assertStringStartsWith('listings/', $listing->image_path);
        Storage::disk('public')->assertExists($listing->image_path);
    }

    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_can_edit_their_own_listing(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);

        $this->actingAs($user)
            ->post("/selling/{$listing->id}", $this->validPayload([
                'title' => 'Cheaper Printing',
                'price' => '0.08',
            ]))
            ->assertRedirect('/selling');

        $listing->refresh();

        $this->assertSame('Cheaper Printing', $listing->title);
        $this->assertSame('0.08', $listing->price);
    }

    public function test_editing_replaces_options_and_can_return_to_one_price(): void
    {
        $user = $this->seller();
        $listing = $this->listing($user->student->seller);
        $listing->options()->createMany([
            ['name' => 'Old A', 'price' => '5.00'],
            ['name' => 'Old B', 'price' => '8.00'],
        ]);

        $this->actingAs($user)->post("/selling/{$listing->id}", $this->validPayload([
            'pricing_mode' => 'options',
            'options' => [
                ['name' => 'New A', 'price' => '12.00'],
                ['name' => 'New B', 'price' => '9.00'],
            ],
        ]));

        $this->assertSame('9.00', $listing->fresh()->price);
        $this->assertSame(['New A', 'New B'], $listing->options()->pluck('name')->all());

        $this->actingAs($user)->post("/selling/{$listing->id}", $this->validPayload([
            'pricing_mode' => 'single',
            'price' => '7.50',
        ]));

        $this->assertSame('7.50', $listing->fresh()->price);
        $this->assertDatabaseCount('listing_options', 0);
    }

    /** Editing without choosing a new file must not wipe the existing photo. */
    public function test_editing_without_a_new_photo_keeps_the_old_one(): void
    {
        Storage::fake('public');

        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('first.png', 600, 400),
        ]));

        $listing  = Listing::firstOrFail();
        $original = $listing->image_path;

        $this->actingAs($user)->post("/selling/{$listing->id}", $this->validPayload([
            'title' => 'Renamed',
        ]));

        $listing->refresh();

        $this->assertSame('Renamed', $listing->title);
        $this->assertSame($original, $listing->image_path);
        Storage::disk('public')->assertExists($original);
    }

    public function test_replacing_a_photo_deletes_the_old_file(): void
    {
        Storage::fake('public');

        $user = $this->seller();

        $this->actingAs($user)->post('/selling', $this->validPayload([
            'image' => UploadedFile::fake()->image('first.png', 600, 400),
        ]));

        $listing = Listing::firstOrFail();
        $first   = $listing->image_path;

        $this->actingAs($user)->post("/selling/{$listing->id}", $this->validPayload([
            'image' => UploadedFile::fake()->image('second.png', 600, 400),
        ]));

        $second = $listing->refresh()->image_path;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    /*
    |--------------------------------------------------------------------------
    | Ownership
    |--------------------------------------------------------------------------
    */

    public function test_a_seller_cannot_edit_another_sellers_listing(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->listing($mei->student->seller, 'Campus Ride');

        $this->actingAs($danish)->get("/selling/{$theirs->id}/edit")->assertNotFound();

        $this->actingAs($danish)
            ->post("/selling/{$theirs->id}", $this->validPayload(['title' => 'Hijacked']))
            ->assertNotFound();

        $this->assertSame('Campus Ride', $theirs->refresh()->title);
    }

    public function test_a_seller_cannot_delete_or_pause_another_sellers_listing(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $theirs = $this->listing($mei->student->seller);

        $this->actingAs($danish)->post("/selling/{$theirs->id}/toggle")->assertNotFound();
        $this->actingAs($danish)->post("/selling/{$theirs->id}/delete")->assertNotFound();

        $this->assertSame(1, Listing::count());
        $this->assertTrue($theirs->refresh()->isAvailable());
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle and delete
    |--------------------------------------------------------------------------
    */

    public function test_a_listing_can_be_paused_and_resumed(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);

        $this->actingAs($user)->post("/selling/{$listing->id}/toggle");
        $this->assertFalse($listing->refresh()->isAvailable());

        $this->actingAs($user)->post("/selling/{$listing->id}/toggle");
        $this->assertTrue($listing->refresh()->isAvailable());
    }

    /** Pause/Resume moved from the Selling list into the edit page. */
    public function test_pause_and_resume_are_on_the_edit_page_not_the_list(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);
        $toggleUrl = route('selling.toggle', $listing);

        $this->actingAs($user)->get('/selling')
            ->assertOk()
            ->assertDontSee($toggleUrl, false)
            ->assertDontSee('Pause listing');

        $this->actingAs($user)->get("/selling/{$listing->id}/edit")
            ->assertOk()
            ->assertSee($toggleUrl, false)
            ->assertSee('Live')
            ->assertSee('Pause listing');

        $this->actingAs($user)->post("/selling/{$listing->id}/toggle")
            ->assertSessionHas('status');

        $this->actingAs($user)->get("/selling/{$listing->id}/edit")
            ->assertSee('Paused')
            ->assertSee('Resume listing');
    }

    public function test_the_edit_page_offers_a_themed_delete_dialog_even_with_orders(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $listing = $this->listing($seller->student->seller);
        Order::fromListing($buyer->student->buyer, $listing, 1);

        $this->actingAs($seller)->get("/selling/{$listing->id}/edit")
            ->assertOk()
            ->assertSee('data-dialog="deleteListing'.$listing->id.'"', false)
            ->assertSee(route('selling.destroy', $listing), false)
            ->assertSee('modal.js', false)
            ->assertDontSee('Has orders')
            ->assertDontSee('confirm(', false);

        // The My listings rows carry Edit only; Delete is not repeated per row.
        $this->actingAs($seller)->get('/selling')
            ->assertOk()
            ->assertSee(route('selling.edit', $listing), false)
            ->assertDontSee('data-dialog="deleteListing', false);
    }

    public function test_deleting_a_listing_is_a_soft_delete(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);

        $this->actingAs($user)
            ->post("/selling/{$listing->id}/delete")
            ->assertRedirect(route('selling.index'))
            ->assertSessionHas('status');

        $this->assertSame(0, Listing::count());
        $this->assertSame(1, Listing::withTrashed()->count());
        $this->assertNotNull(Listing::withTrashed()->find($listing->id)->deleted_at);

        // The flash message still names the title, so check for the card's own link.
        $this->actingAs($user)->get('/selling')->assertDontSee(route('selling.edit', $listing), false);
    }

    /**
     * orders.listing_id is RESTRICT, so a hard delete was refused once a
     * listing had sold. The soft delete keeps the row, so it is allowed and
     * the order still shows what was bought.
     */
    public function test_a_listing_with_orders_can_be_deleted_and_the_order_keeps_its_record(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $listing = $this->listing($seller->student->seller);
        $order = Order::fromListing($buyer->student->buyer, $listing, 10);

        $this->actingAs($seller)
            ->post("/selling/{$listing->id}/delete")
            ->assertSessionHas('status');

        $this->assertSoftDeleted('listings', ['id' => $listing->id]);
        $this->assertSame('Cheap Printing', $order->fresh()->listing->title);

        $this->actingAs($buyer)->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Cheap Printing');
        $this->actingAs($seller)->get("/selling/orders/{$order->id}")
            ->assertOk()
            ->assertSee('Cheap Printing');
    }

    public function test_a_deleted_listing_disappears_from_the_marketplace(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $listing = $this->listing($seller->student->seller);

        $this->actingAs($seller)->post("/selling/{$listing->id}/delete");

        $this->actingAs($buyer)->get('/browse')->assertOk()->assertDontSee(route('listings.show', $listing), false);
        $this->actingAs($buyer)->get("/listings/{$listing->id}")->assertNotFound();
        // Ordering explains the withdrawal instead of a bare 404 (a buyer may
        // still have the form open from before the Delete).
        $this->actingAs($buyer)->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHas('problem', 'That listing was withdrawn while you were ordering. Nothing has been charged.');
        $this->assertSame(0, Order::count());
    }

    public function test_a_deleted_listing_cannot_be_edited_resumed_or_deleted_again(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);
        $this->actingAs($user)->post("/selling/{$listing->id}/delete");

        $this->actingAs($user)->get("/selling/{$listing->id}/edit")->assertNotFound();
        $this->actingAs($user)->post("/selling/{$listing->id}", $this->validPayload())->assertNotFound();
        $this->actingAs($user)->post("/selling/{$listing->id}/toggle")->assertNotFound();
        $this->actingAs($user)->post("/selling/{$listing->id}/delete")->assertNotFound();

        $this->assertSame('Cheap Printing', Listing::withTrashed()->find($listing->id)->title);
    }

    public function test_a_deleted_listing_no_longer_matches_urgent_requests(): void
    {
        $seller = $this->seller();
        $buyer  = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $listing = $this->listing($seller->student->seller);

        $this->actingAs($seller)->post("/selling/{$listing->id}/delete");

        $urgentRequest = \App\Models\UrgentRequest::raise($buyer->student->buyer, $this->printing->id, '5.00', 'Need printing');
        $this->assertFalse($urgentRequest->targetSellers()->exists());
    }

    /** The deleted row still references the category, so the category stays protected. */
    public function test_a_category_holding_only_deleted_listings_stays_protected(): void
    {
        $user    = $this->seller();
        $listing = $this->listing($user->student->seller);
        $this->actingAs($user)->post("/selling/{$listing->id}/delete");

        $this->assertTrue($this->printing->listings()->exists());
    }

    /*
    |--------------------------------------------------------------------------
    | The list
    |--------------------------------------------------------------------------
    */

    public function test_the_list_shows_only_your_own_listings(): void
    {
        $danish = $this->seller();
        $mei    = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->listing($danish->student->seller, 'Cheap Printing');
        $this->listing($mei->student->seller, 'Campus Ride');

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
