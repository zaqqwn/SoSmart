<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC28 Update Product and Service Status, UC29 Manage Category, UC30 View Reviews, UC31 Update Review Status. */
class ModerateMarketplaceContentTest extends TestCase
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
            'icon' => 'print',
            'type' => 'service',
        ]);
    }

    private function listing(User $seller, Category $category, string $title = 'Fast printing'): Listing
    {
        return $seller->student->seller->listings()->create([
            'category_id' => $category->id,
            'title' => $title,
            'description' => 'Printed carefully near the library.',
            'price' => '0.20',
            'price_unit' => 'per page',
            'availability_status' => 'available',
        ])->refresh();
    }

    private function completedOrder(User $buyer, Listing $listing): Order
    {
        $order = Order::fromListing($buyer->student->buyer, $listing, 2);
        $order->status = 'completed';
        $order->save();

        return $order->refresh();
    }

    // --- ACCESS CONTROL AND ADMIN DIRECTORY ---
    public function test_uc18_routes_require_an_administrator(): void
    {
        $student = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $listing = $this->listing($seller, $category);
        $review = $this->completedOrder($student, $listing)->leaveReview(5, 'Excellent.');

        $routes = [
            ['get', '/admin/listings'],
            ['get', "/admin/listings/{$listing->id}"],
            ['post', "/admin/listings/{$listing->id}/remove"],
            ['post', "/admin/listings/{$listing->id}/restore"],
            ['get', '/admin/reviews'],
            ['post', "/admin/reviews/{$review->id}/remove"],
            ['post', "/admin/reviews/{$review->id}/restore"],
            ['get', '/admin/categories'],
            ['post', '/admin/categories'],
            ['post', "/admin/categories/{$category->slug}"],
            ['post', "/admin/categories/{$category->slug}/delete"],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->{$method}($uri)->assertRedirect('/login');
            $this->actingAs($student)->{$method}($uri)->assertForbidden();
            $this->post('/logout');
        }

        $this->assertSame('visible', $listing->fresh()->moderation_status);
        $this->assertSame('visible', $review->fresh()->moderation_status);
    }

    public function test_admin_can_search_filter_and_open_listing_details(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');
        $printListing = $this->listing($seller, $printing, 'Thesis printing');
        $ride = $this->listing($seller, $transport, 'Campus ride');
        $ride->markUnavailable();

        $this->actingAs($admin)->get('/admin/listings?q=Aina&category='.$printing->id.'&status=available')
            ->assertOk()
            ->assertSee('Thesis printing')
            ->assertDontSee('Campus ride')
            ->assertSee('<h1>Products and services</h1>', false)
            ->assertSee('Products &amp; services', false)
            ->assertSee('Categories')
            ->assertSee('Reviews');

        $this->actingAs($admin)->get("/admin/listings/{$printListing->id}")
            ->assertOk()
            ->assertSee('Printed carefully near the library.')
            ->assertSee('Aina Sofea')
            ->assertSee('<dialog id="removeListingDialog"', false)
            ->assertDontSee('return confirm(', false);

        $this->actingAs($admin)->get('/admin/listings?status[]=removed&q[]=bad&category[]=1')
            ->assertOk();
    }

    public function test_listing_directory_paginates_every_ten_listings_and_keeps_filters(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $category = $this->category();

        foreach (range(1, 11) as $number) {
            $this->listing($seller, $category, 'Paginated listing '.str_pad((string) $number, 2, '0', STR_PAD_LEFT));
        }

        $url = '/admin/listings?status=available&category='.$category->id;
        $firstPage = $this->actingAs($admin)->get($url);
        $firstPage->assertOk()
            ->assertViewHas('listings', fn ($listings) => $listings->perPage() === 10 && $listings->count() === 10)
            ->assertDontSee('Paginated listing 01')
            ->assertSee('status=available', false)
            ->assertSee('category='.$category->id, false)
            ->assertSee('page=2', false);

        $this->actingAs($admin)->get($url.'&page=2')
            ->assertOk()
            ->assertSee('Paginated listing 01');
    }

    // --- LISTING MODERATION ---
    public function test_removing_a_listing_hides_it_everywhere_but_preserves_history(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $listing = $this->listing($seller, $this->category(), 'Questionable listing');
        $order = $this->completedOrder($buyer, $listing);

        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/remove")
            ->assertRedirect(route('admin.listings.show', $listing))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'moderation_status' => 'removed',
            'availability_status' => 'available',
        ]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'listing_id' => $listing->id]);

        $this->actingAs($buyer)->get('/browse')->assertDontSee('Questionable listing');
        $this->actingAs($buyer)->get("/listings/{$listing->id}")->assertNotFound();
        $this->actingAs($buyer)->post("/listings/{$listing->id}/order", ['quantity' => 1])
            ->assertSessionHas('problem');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_seller_cannot_change_or_republish_an_admin_removed_listing(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $listing = $this->listing($seller, $this->category());
        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/remove");

        $this->actingAs($seller)->get("/selling/{$listing->id}/edit")
            ->assertRedirect(route('selling.index'))->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$listing->id}/toggle")
            ->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$listing->id}", [
            'category_id' => $listing->category_id,
            'title' => 'Changed title',
            'description' => 'Changed description.',
            'price' => '3.00',
        ])->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$listing->id}/delete")
            ->assertSessionHas('problem');

        $this->assertSame('Fast printing', $listing->fresh()->title);
        $this->assertSame('removed', $listing->fresh()->moderation_status);
    }

    public function test_restoring_a_listing_preserves_the_sellers_availability_setting(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $listing = $this->listing($seller, $this->category());
        $listing->markUnavailable();

        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/remove");
        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/restore")
            ->assertSessionHas('status');

        $listing->refresh();
        $this->assertSame('visible', $listing->moderation_status);
        $this->assertSame('unavailable', $listing->availability_status);

        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/restore")
            ->assertSessionHas('problem', 'This listing is already visible.');
    }

    public function test_removed_listing_no_longer_qualifies_seller_for_urgent_request(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $listing = $this->listing($seller, $category);
        $urgentRequest = UrgentRequest::raise($buyer->student->buyer, $category->id, '5.00');

        $this->assertTrue($urgentRequest->targetSellers()->whereKey($seller->id)->exists());
        $this->actingAs($admin)->post("/admin/listings/{$listing->id}/remove");
        $this->assertFalse($urgentRequest->targetSellers()->whereKey($seller->id)->exists());
    }

    // --- REVIEW MODERATION ---
    public function test_removing_review_hides_content_and_excludes_it_from_seller_rating(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $listing = $this->listing($seller, $this->category());
        $order = $this->completedOrder($buyer, $listing);
        $review = $order->leaveReview(1, 'Abusive words here.')->refresh();

        $this->assertSame(1.0, $seller->student->seller->averageRating());
        $this->actingAs($admin)->post("/admin/reviews/{$review->id}/remove")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'moderation_status' => 'removed']);
        $this->assertNull($seller->student->seller->averageRating());
        $this->assertSame(0, $seller->student->seller->reviewCount());

        $this->actingAs($buyer)->get("/orders/{$order->id}")
            ->assertSee('This review was removed by an administrator')
            ->assertDontSee('Abusive words here.')
            ->assertDontSee('Submit review');
        $this->actingAs($seller)->get("/selling/orders/{$order->id}")
            ->assertSee('This review was removed by an administrator')
            ->assertDontSee('Abusive words here.');

        $this->actingAs($buyer)->post("/orders/{$order->id}/review", ['rating' => 5])
            ->assertSessionHas('problem', 'This order already has a review.');
    }

    public function test_restoring_review_returns_it_to_rating_and_student_views(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $order = $this->completedOrder($buyer, $this->listing($seller, $this->category()));
        $review = $order->leaveReview(4, 'Helpful seller.')->refresh();

        $this->actingAs($admin)->post("/admin/reviews/{$review->id}/remove");
        $this->actingAs($admin)->post("/admin/reviews/{$review->id}/restore")
            ->assertSessionHas('status');

        $this->assertSame(4.0, $seller->student->seller->averageRating());
        $this->actingAs($buyer)->get("/orders/{$order->id}")
            ->assertSee('Helpful seller.')
            ->assertDontSee('removed by an administrator');
        $this->actingAs($admin)->post("/admin/reviews/{$review->id}/restore")
            ->assertSessionHas('problem', 'This review is already visible.');
    }

    public function test_admin_can_filter_reviews_and_user_text_is_escaped(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $first = $this->completedOrder($buyer, $this->listing($seller, $this->category(), 'First listing'));
        $first->leaveReview(1, '<script>alert("bad")</script> rude');
        $second = $this->completedOrder($buyer, $first->listing);
        $second->leaveReview(5, 'Excellent work.');

        $this->actingAs($admin)->get('/admin/reviews?rating=1&q=Arif')
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;bad&quot;)&lt;/script&gt; rude', false)
            ->assertDontSee('<script>alert("bad")</script>', false)
            ->assertDontSee('Excellent work.')
            ->assertSee('removeReview')
            ->assertDontSee('return confirm(', false);

        $this->actingAs($admin)->get('/admin/reviews?rating[]=1&status[]=visible&q[]=bad')->assertOk();
    }

    // --- CATEGORY MANAGEMENT ---
    public function test_admin_can_create_and_edit_category_while_slug_stays_stable(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Book Delivery', 'type' => 'service', 'icon' => 'car',
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('status');

        $category = Category::where('slug', 'book-delivery')->firstOrFail();
        $this->actingAs($admin)->post("/admin/categories/{$category->slug}", [
            'name' => 'Library Delivery', 'type' => 'service', 'icon' => 'box',
        ])->assertSessionHas('status', 'Category updated. Its URL stayed the same.');

        $category->refresh();
        $this->assertSame('Library Delivery', $category->name);
        $this->assertSame('book-delivery', $category->slug);
        $this->assertSame('box', $category->icon);
    }

    public function test_category_validation_rejects_duplicates_invalid_options_and_bad_shapes(): void
    {
        $admin = $this->admin();
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Printing', 'type' => 'unknown', 'icon' => 'unsafe-icon',
        ])->assertSessionHasErrors(['name', 'type', 'icon']);

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => ['Printing'], 'type' => ['service'], 'icon' => ['print'],
        ])->assertSessionHasErrors(['name', 'type', 'icon']);

        $this->actingAs($admin)->post("/admin/categories/{$transport->slug}", [
            'name' => $printing->name, 'type' => 'service', 'icon' => 'car',
        ])->assertSessionHasErrors(['name'], null, 'category'.$transport->id);

        $this->assertSame('Transport', $transport->fresh()->name);
        $this->assertDatabaseCount('categories', 2);
    }

    public function test_admin_can_delete_unused_category_but_not_one_used_by_listing_or_urgent_request(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $usedByListing = $this->category('Printing', 'printing');
        $usedByUrgentRequest = $this->category('Transport', 'transport');
        $unused = $this->category('Books', 'books');
        $this->listing($seller, $usedByListing);
        UrgentRequest::raise($buyer->student->buyer, $usedByUrgentRequest->id, '5.00');

        $this->actingAs($admin)->post("/admin/categories/{$usedByListing->slug}/delete")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/categories/{$usedByUrgentRequest->slug}/delete")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/categories/{$unused->slug}/delete")
            ->assertSessionHas('status', 'Unused category deleted.');

        $this->assertDatabaseHas('categories', ['id' => $usedByListing->id]);
        $this->assertDatabaseHas('categories', ['id' => $usedByUrgentRequest->id]);
        $this->assertDatabaseMissing('categories', ['id' => $unused->id]);
    }

    public function test_malformed_content_ids_are_not_found_and_get_requests_never_moderate(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $listing = $this->listing($seller, $this->category());

        $this->actingAs($admin)->get("/admin/listings/{$listing->id}")->assertOk();
        $this->assertSame('visible', $listing->fresh()->moderation_status);

        $this->actingAs($admin)->get('/admin/listings/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/reviews/not-a-number/remove')->assertNotFound();
        $this->actingAs($admin)->post('/admin/categories/does-not-exist/delete')->assertNotFound();
    }
}
