<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * UC09 View Product and Service (list, search and category filter).
 */
class BrowseItemsTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private Category $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing  = Category::create(['categoryName' => 'Printing',  'categorySlug' => 'printing',  'categoryIcon' => 'print', 'categoryType' => 'service']);
        $this->transport = Category::create(['categoryName' => 'Transport', 'categorySlug' => 'transport', 'categoryIcon' => 'car',   'categoryType' => 'service']);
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

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);

        return $user;
    }

    private function seller(string $name, string $email, string $matric): Seller
    {
        return $this->student($name, $email, $matric)->student->seller()->create([]);
    }

    private function item(Seller $seller, Category $category, string $title, string $description = 'Something useful.'): Item
    {
        return $seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle'       => $title,
            'itemDesc' => $description,
            'itemPrice'       => '5.00',
            'itemPriceUnit'  => 'per job',
        ]);
    }

    /** Someone signed in, because /browse sits behind auth + active. */
    private function buyer(): User
    {
        return $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
    }

    private function danish(): Seller
    {
        return $this->seller('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');
    }

    /*
    |--------------------------------------------------------------------------
    | Tests
    |--------------------------------------------------------------------------
    */

    public function test_available_items_are_shown(): void
    {
        $this->item($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('Available now')
            ->assertSee('Hi, Arif')
            ->assertSee('Categories')
            ->assertSee('All items')
            ->assertSee('href="'.route('home').'" class="site-logo"', false)
            ->assertSee('src="'.asset('images/sosmart-logo-small.png'), false)
            ->assertSee('<span class="site-logo-text">SoSmart</span>', false)
            ->assertSee('Search food, printing, rides, sellers')
            ->assertSee('Send request')
            ->assertSee('href="'.route('urgent-requests.create').'"', false)
            ->assertSee('Cheap Printing')
            ->assertSee('Danish Haikal');
    }

    public function test_a_card_picture_and_its_item_page_share_one_transition_name(): void
    {
        $item = $this->item($this->danish(), $this->printing, 'Cheap Printing');
        $buyer   = $this->buyer();
        $name    = 'view-transition-name: item-'.$item->itemID;

        // The browser grows the card picture into the item page picture
        // only when both carry the same name (main.css, PAGE TRANSITIONS).
        $this->actingAs($buyer)->get('/browse')->assertOk()->assertSee($name, false);
        $this->actingAs($buyer)->get(route('items.show', $item))->assertOk()->assertSee($name, false);
    }

    public function test_every_layout_loads_the_double_submit_guard(): void
    {
        $script = 'js/submit-busy.js';

        // Guest, signed-in and Admin layouts.
        $this->get('/login')->assertOk()->assertSee($script, false);
        $this->actingAs($this->buyer())->get('/browse')->assertOk()->assertSee($script, false);

        $admin = User::create(['userName' => 'Rahman Admin', 'userEmail' => 'rahman@uitm.edu.my', 'userPass' => 'secret1234']);
        $admin->role              = 'admin';
        $admin->accountStatus    = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();
        $admin->admin()->create(['staffID' => 'STAFF001']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($script, false);
    }

    public function test_a_withdrawn_item_is_hidden(): void
    {
        $this->item($this->danish(), $this->printing, 'Poster Printing A2')->markUnavailable();

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertDontSee('Poster Printing A2');
    }

    public function test_filtering_by_category_excludes_other_categories(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->item($this->danish(), $this->printing, 'Cheap Printing');
        $this->item($mei, $this->transport, 'Campus Ride');

        $this->actingAs($this->buyer())
            ->get('/browse?category=printing')
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertDontSee('Campus Ride');
    }

    public function test_search_matches_the_title(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->item($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->item($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

        $this->actingAs($this->buyer())
            ->get('/browse?q=Binding')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Campus Ride');
    }

    public function test_search_also_matches_the_description(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->item($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->item($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

        // The word appears only in the description, never in a title.
        $this->actingAs($this->buyer())
            ->get('/browse?q=pillion')
            ->assertOk()
            ->assertSee('Campus Ride')
            ->assertDontSee('Report Binding');
    }

    public function test_search_also_matches_the_seller_name(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->item($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->item($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

        // "Danish" appears in neither title nor description - only on the
        // users row two levels up the hierarchy.
        $this->actingAs($this->buyer())
            ->get('/browse?q=Danish')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Campus Ride');
    }

    public function test_a_seller_name_search_still_respects_the_category_filter(): void
    {
        $danish = $this->danish();

        $this->item($danish, $this->printing, 'Report Binding');
        $this->item($danish, $this->transport, 'Late Night Ride');

        $this->actingAs($this->buyer())
            ->get('/browse?q=Danish&category=printing')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Late Night Ride');
    }

    /**
     * Guards the grouping closure in Item::scopeSearch. If the OR branches
     * were not wrapped, available() would bind to the last branch only and a
     * withdrawn item would come back from a seller name search.
     */
    public function test_a_seller_name_search_does_not_surface_withdrawn_items(): void
    {
        $danish = $this->danish();

        $this->item($danish, $this->printing, 'Report Binding');
        $this->item($danish, $this->printing, 'Poster Printing A2')->markUnavailable();

        $this->actingAs($this->buyer())
            ->get('/browse?q=Danish')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Poster Printing A2');
    }

    /**
     * sellers.isAvailable governs urgent request targeting only. A
     * seller who has opted out of urgent requests is still open for normal trade,
     * so their items must stay in the marketplace.
     */
    public function test_a_seller_who_declines_urgent_requests_still_appears_in_the_marketplace(): void
    {
        $farah = $this->seller('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899');
        $farah->update(['isAvailable' => false]);

        $this->item($farah, $this->transport, 'Weekend Airport Run');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('Weekend Airport Run');
    }

    public function test_a_search_with_no_matches_shows_the_empty_state(): void
    {
        $this->item($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse?q=helicopter')
            ->assertOk()
            ->assertSee('Nothing matches that yet')
            ->assertSee('empty-scene-tag', false) // a blank price tag, "RM ?"
            ->assertDontSee('Cheap Printing');
    }

    public function test_an_empty_marketplace_has_a_clear_message_without_a_category_gap(): void
    {
        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('There are no available items')
            ->assertSee('right now.')
            ->assertDontSee('items in right now');
    }

    public function test_an_unknown_category_slug_shows_everything_rather_than_a_404(): void
    {
        $this->item($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse?category=does-not-exist')
            ->assertOk()
            ->assertSee('Cheap Printing');
    }

    public function test_the_category_filter_survives_paging(): void
    {
        $danish = $this->danish();

        // 21 items against a page size of 20, so there is a page two.
        for ($i = 1; $i <= 21; $i++) {
            $this->item($danish, $this->printing, "Printing Job {$i}");
        }

        $this->actingAs($this->buyer())
            ->get('/browse?category=printing')
            ->assertOk()
            // The page 2 link has to carry the category, or paging drops it.
            ->assertSee('category=printing')
            ->assertSee('page=2');
    }

    public function test_a_seller_with_no_reviews_shows_no_rating(): void
    {
        $this->item($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('No reviews yet');
    }

    /** The star on a card is about that product, so one seller's two items differ. */
    public function test_each_card_shows_its_own_product_rating_not_the_sellers(): void
    {
        $danish   = $this->danish();
        $printing = $this->item($danish, $this->printing, 'Cheap Printing');
        $ride     = $this->item($danish, $this->transport, 'Airport Run');
        $this->item($danish, $this->transport, 'Campus Shuttle');
        $buyer    = $this->buyer();

        $this->reviewed($buyer, $printing, 5);
        $this->reviewed($buyer, $printing, 4);
        $this->reviewed($buyer, $ride, 2);

        $this->actingAs($buyer)->get('/browse?q=Cheap')->assertOk()
            ->assertSeeInOrder(['Cheap Printing', '4.5', '(2)'])->assertDontSee('&#9733; 3.7', false);
        $this->actingAs($buyer)->get('/browse?q=Airport')->assertOk()
            ->assertSeeInOrder(['Airport Run', '2.0', '(1)']);

        // A new product of a rated seller has no rating of its own yet.
        $this->actingAs($buyer)->get('/browse?q=Shuttle')->assertOk()
            ->assertSeeInOrder(['Campus Shuttle', 'No reviews yet']);

        // The item page keeps both, and says which one is the seller's.
        $this->actingAs($buyer)->get(route('items.show', $ride))->assertOk()
            ->assertSee('2.0 average')
            ->assertSee('Seller rating 3.7 out of 5');
    }

    public function test_a_removed_review_does_not_count_towards_the_product_rating(): void
    {
        $item  = $this->item($this->danish(), $this->printing, 'Cheap Printing');
        $buyer = $this->buyer();

        $this->reviewed($buyer, $item, 5);
        $this->reviewed($buyer, $item, 1)->forceFill(['reviewStatus' => 'removed'])->save();

        $this->actingAs($buyer)->get('/browse')->assertOk()->assertSeeInOrder(['Cheap Printing', '5.0', '(1)']);
    }

    /** A completed order for this item, reviewed by its buyer. */
    private function reviewed(User $buyer, Item $item, int $rating): Review
    {
        $order = new Order;
        $order->forceFill([
            'buyerID' => $buyer->userID, 'sellerID' => $item->sellerID, 'itemID' => $item->itemID,
            'agreedPrice' => '5.00', 'orderStatus' => 'completed',
        ])->save();

        return $order->refresh()->leaveReview($rating, null);
    }

    /**
     * Guards the eager loading in ItemController.
     *
     * Without with(), each card would run roughly three extra queries for its
     * category, seller and seller's user. This ceiling is loose enough not to
     * be brittle and tight enough to catch that.
     */
    public function test_a_full_page_does_not_run_a_query_per_card(): void
    {
        $danish = $this->danish();

        for ($i = 1; $i <= 6; $i++) {
            $this->item($danish, $this->printing, "Printing Job {$i}");
        }

        $buyer = $this->buyer();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($buyer)->get('/browse')->assertOk();

        $this->assertLessThan(
            15,
            count(DB::getQueryLog()),
            'Browse is running too many queries - the eager loading has probably been dropped.'
        );
    }
}
