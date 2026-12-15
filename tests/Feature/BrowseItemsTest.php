<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * UC09 View Product and Service (list, search and category filter).
 */
class BrowseListingsTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private Category $transport;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing  = Category::create(['name' => 'Printing',  'slug' => 'printing',  'icon' => 'print', 'type' => 'service']);
        $this->transport = Category::create(['name' => 'Transport', 'slug' => 'transport', 'icon' => 'car',   'type' => 'service']);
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

        $student = $user->student()->create(['matric_no' => $matric]);
        $student->buyer()->create([]);

        return $user;
    }

    private function seller(string $name, string $email, string $matric): Seller
    {
        return $this->student($name, $email, $matric)->student->seller()->create([]);
    }

    private function listing(Seller $seller, Category $category, string $title, string $description = 'Something useful.'): Listing
    {
        return $seller->listings()->create([
            'category_id' => $category->id,
            'title'       => $title,
            'description' => $description,
            'price'       => '5.00',
            'price_unit'  => 'per job',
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

    public function test_available_listings_are_shown(): void
    {
        $this->listing($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('Available now')
            ->assertSee('Hi, Arif')
            ->assertSee('Categories')
            ->assertSee('All listings')
            ->assertSee('href="'.route('home').'" class="site-logo"', false)
            ->assertSee('src="'.asset('images/sosmart-logo-small.png'), false)
            ->assertSee('<span class="site-logo-text">SoSmart</span>', false)
            ->assertSee('Search food, printing, rides, sellers')
            ->assertSee('Send request')
            ->assertSee('href="'.route('urgent-requests.create').'"', false)
            ->assertSee('Cheap Printing')
            ->assertSee('Danish Haikal');
    }

    public function test_a_card_picture_and_its_listing_page_share_one_transition_name(): void
    {
        $listing = $this->listing($this->danish(), $this->printing, 'Cheap Printing');
        $buyer   = $this->buyer();
        $name    = 'view-transition-name: listing-'.$listing->id;

        // The browser grows the card picture into the listing page picture
        // only when both carry the same name (main.css, PAGE TRANSITIONS).
        $this->actingAs($buyer)->get('/browse')->assertOk()->assertSee($name, false);
        $this->actingAs($buyer)->get(route('listings.show', $listing))->assertOk()->assertSee($name, false);
    }

    public function test_every_layout_loads_the_double_submit_guard(): void
    {
        $script = 'js/submit-busy.js';

        // Guest, signed-in and Admin layouts.
        $this->get('/login')->assertOk()->assertSee($script, false);
        $this->actingAs($this->buyer())->get('/browse')->assertOk()->assertSee($script, false);

        $admin = User::create(['name' => 'Rahman Admin', 'email' => 'rahman@uitm.edu.my', 'password' => 'secret1234']);
        $admin->role              = 'admin';
        $admin->account_status    = 'verified';
        $admin->email_verified_at = now();
        $admin->save();
        $admin->admin()->create(['staff_id' => 'STAFF001']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee($script, false);
    }

    public function test_a_withdrawn_listing_is_hidden(): void
    {
        $this->listing($this->danish(), $this->printing, 'Poster Printing A2')->markUnavailable();

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertDontSee('Poster Printing A2');
    }

    public function test_filtering_by_category_excludes_other_categories(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->listing($this->danish(), $this->printing, 'Cheap Printing');
        $this->listing($mei, $this->transport, 'Campus Ride');

        $this->actingAs($this->buyer())
            ->get('/browse?category=printing')
            ->assertOk()
            ->assertSee('Cheap Printing')
            ->assertDontSee('Campus Ride');
    }

    public function test_search_matches_the_title(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->listing($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->listing($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

        $this->actingAs($this->buyer())
            ->get('/browse?q=Binding')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Campus Ride');
    }

    public function test_search_also_matches_the_description(): void
    {
        $mei = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->listing($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->listing($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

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

        $this->listing($this->danish(), $this->printing, 'Report Binding', 'Comb binding with a clear cover.');
        $this->listing($mei, $this->transport, 'Campus Ride', 'Motorcycle pillion within campus.');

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

        $this->listing($danish, $this->printing, 'Report Binding');
        $this->listing($danish, $this->transport, 'Late Night Ride');

        $this->actingAs($this->buyer())
            ->get('/browse?q=Danish&category=printing')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Late Night Ride');
    }

    /**
     * Guards the grouping closure in Listing::scopeSearch. If the OR branches
     * were not wrapped, available() would bind to the last branch only and a
     * withdrawn listing would come back from a seller name search.
     */
    public function test_a_seller_name_search_does_not_surface_withdrawn_listings(): void
    {
        $danish = $this->danish();

        $this->listing($danish, $this->printing, 'Report Binding');
        $this->listing($danish, $this->printing, 'Poster Printing A2')->markUnavailable();

        $this->actingAs($this->buyer())
            ->get('/browse?q=Danish')
            ->assertOk()
            ->assertSee('Report Binding')
            ->assertDontSee('Poster Printing A2');
    }

    /**
     * sellers.is_available governs urgent request targeting only. A
     * seller who has opted out of urgent requests is still open for normal trade,
     * so their listings must stay in the marketplace.
     */
    public function test_a_seller_who_declines_urgent_requests_still_appears_in_the_marketplace(): void
    {
        $farah = $this->seller('Farah Nadia', 'farah@student.uitm.edu.my', '2021778899');
        $farah->update(['is_available' => false]);

        $this->listing($farah, $this->transport, 'Weekend Airport Run');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('Weekend Airport Run');
    }

    public function test_a_search_with_no_matches_shows_the_empty_state(): void
    {
        $this->listing($this->danish(), $this->printing, 'Cheap Printing');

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
            ->assertSee('There are no available listings')
            ->assertSee('right now.')
            ->assertDontSee('listings in right now');
    }

    public function test_an_unknown_category_slug_shows_everything_rather_than_a_404(): void
    {
        $this->listing($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse?category=does-not-exist')
            ->assertOk()
            ->assertSee('Cheap Printing');
    }

    public function test_the_category_filter_survives_paging(): void
    {
        $danish = $this->danish();

        // Seven listings against a page size of six, so there is a page two.
        for ($i = 1; $i <= 7; $i++) {
            $this->listing($danish, $this->printing, "Printing Job {$i}");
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
        $this->listing($this->danish(), $this->printing, 'Cheap Printing');

        $this->actingAs($this->buyer())
            ->get('/browse')
            ->assertOk()
            ->assertSee('No reviews yet');
    }

    /**
     * Guards the eager loading in ListingController.
     *
     * Without with(), each card would run roughly three extra queries for its
     * category, seller and seller's user. This ceiling is loose enough not to
     * be brittle and tight enough to catch that.
     */
    public function test_a_full_page_does_not_run_a_query_per_card(): void
    {
        $danish = $this->danish();

        for ($i = 1; $i <= 6; $i++) {
            $this->listing($danish, $this->printing, "Printing Job {$i}");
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
