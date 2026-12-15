<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\Item;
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
            'categoryIcon' => 'print',
            'categoryType' => 'service',
        ]);
    }

    private function item(User $seller, Category $category, string $title = 'Fast printing'): Item
    {
        return $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle' => $title,
            'itemDesc' => 'Printed carefully near the library.',
            'itemPrice' => '0.20',
            'itemPriceUnit' => 'per page',
            'availabilityStatus' => 'available',
        ])->refresh();
    }

    private function completedOrder(User $buyer, Item $item): Order
    {
        $order = Order::fromItem($buyer->student->buyer, $item, 2);
        $order->orderStatus = 'completed';
        $order->save();

        return $order->refresh();
    }

    // --- ACCESS CONTROL AND ADMIN DIRECTORY ---
    public function test_uc18_routes_require_an_administrator(): void
    {
        $student = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $item = $this->item($seller, $category);
        $review = $this->completedOrder($student, $item)->leaveReview(5, 'Excellent.');

        $routes = [
            ['get', '/admin/items'],
            ['get', "/admin/items/{$item->itemID}"],
            ['post', "/admin/items/{$item->itemID}/remove"],
            ['post', "/admin/items/{$item->itemID}/restore"],
            ['get', '/admin/reviews'],
            ['post', "/admin/reviews/{$review->reviewID}/remove"],
            ['post', "/admin/reviews/{$review->reviewID}/restore"],
            ['get', '/admin/categories'],
            ['post', '/admin/categories'],
            ['post', "/admin/categories/{$category->categorySlug}"],
            ['post', "/admin/categories/{$category->categorySlug}/delete"],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->{$method}($uri)->assertRedirect('/login');
            $this->actingAs($student)->{$method}($uri)->assertForbidden();
            $this->post('/logout');
        }

        $this->assertSame('visible', $item->fresh()->moderationStatus);
        $this->assertSame('visible', $review->fresh()->reviewStatus);
    }

    public function test_admin_can_search_filter_and_open_item_details(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');
        $printItem = $this->item($seller, $printing, 'Thesis printing');
        $ride = $this->item($seller, $transport, 'Campus ride');
        $ride->markUnavailable();

        $this->actingAs($admin)->get('/admin/items?q=Aina&category='.$printing->categoryID.'&status=available')
            ->assertOk()
            ->assertSee('Thesis printing')
            ->assertDontSee('Campus ride')
            ->assertSee('<h1>Products and services</h1>', false)
            ->assertSee('Products &amp; services', false)
            ->assertSee('Categories')
            ->assertSee('Reviews');

        $this->actingAs($admin)->get("/admin/items/{$printItem->itemID}")
            ->assertOk()
            ->assertSee('Printed carefully near the library.')
            ->assertSee('Aina Sofea')
            ->assertSee('<dialog id="removeItemDialog"', false)
            ->assertDontSee('return confirm(', false);

        $this->actingAs($admin)->get('/admin/items?status[]=removed&q[]=bad&category[]=1')
            ->assertOk();
    }

    public function test_item_directory_paginates_every_ten_items_and_keeps_filters(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $category = $this->category();

        foreach (range(1, 11) as $number) {
            $this->item($seller, $category, 'Paginated item '.str_pad((string) $number, 2, '0', STR_PAD_LEFT));
        }

        $url = '/admin/items?status=available&category='.$category->categoryID;
        $firstPage = $this->actingAs($admin)->get($url);
        $firstPage->assertOk()
            ->assertViewHas('items', fn ($items) => $items->perPage() === 10 && $items->count() === 10)
            ->assertDontSee('Paginated item 01')
            ->assertSee('status=available', false)
            ->assertSee('category='.$category->categoryID, false)
            ->assertSee('page=2', false);

        $this->actingAs($admin)->get($url.'&page=2')
            ->assertOk()
            ->assertSee('Paginated item 01');
    }

    // --- ITEM MODERATION ---
    public function test_removing_a_item_hides_it_everywhere_but_preserves_history(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $item = $this->item($seller, $this->category(), 'Questionable item');
        $order = $this->completedOrder($buyer, $item);

        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove")
            ->assertRedirect(route('admin.items.show', $item))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('items', [
            'itemID' => $item->itemID,
            'moderationStatus' => 'removed',
            'availabilityStatus' => 'available',
        ]);
        $this->assertDatabaseHas('orders', ['orderID' => $order->orderID, 'itemID' => $item->itemID]);

        $this->actingAs($buyer)->get('/browse')->assertDontSee('Questionable item');
        $this->actingAs($buyer)->get("/items/{$item->itemID}")->assertNotFound();
        $this->actingAs($buyer)->post("/items/{$item->itemID}/order", ['orderQuantity' => 1])
            ->assertSessionHas('problem');
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_seller_cannot_change_or_republish_an_admin_removed_item(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $item = $this->item($seller, $this->category());
        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove");

        $this->actingAs($seller)->get("/selling/{$item->itemID}/edit")
            ->assertRedirect(route('selling.index'))->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$item->itemID}/toggle")
            ->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$item->itemID}", [
            'categoryID' => $item->categoryID,
            'itemTitle' => 'Changed title',
            'itemDesc' => 'Changed description.',
            'itemPrice' => '3.00',
        ])->assertSessionHas('problem');
        $this->actingAs($seller)->post("/selling/{$item->itemID}/delete")
            ->assertSessionHas('problem');

        $this->assertSame('Fast printing', $item->fresh()->itemTitle);
        $this->assertSame('removed', $item->fresh()->moderationStatus);
    }

    public function test_restoring_a_item_preserves_the_sellers_availability_setting(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $item = $this->item($seller, $this->category());
        $item->markUnavailable();

        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove");
        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/restore")
            ->assertSessionHas('status');

        $item->refresh();
        $this->assertSame('visible', $item->moderationStatus);
        $this->assertSame('unavailable', $item->availabilityStatus);

        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/restore")
            ->assertSessionHas('problem', 'This item is already visible.');
    }

    public function test_removed_item_no_longer_qualifies_seller_for_urgent_request(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $category = $this->category();
        $item = $this->item($seller, $category);
        $urgentRequest = UrgentRequest::raise($buyer->student->buyer, $category->categoryID, '5.00');

        $this->assertTrue($urgentRequest->targetSellers()->whereKey($seller->userID)->exists());
        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove");
        $this->assertFalse($urgentRequest->targetSellers()->whereKey($seller->userID)->exists());
    }

    /**
     * An item taken down while an order on it is still open would let the
     * seller keep accepting and fulfilling it. Removal waits for every open
     * status; completed and cancelled orders do not hold it.
     */
    public function test_a_item_with_an_open_order_cannot_be_removed_until_it_closes(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $item = $this->item($seller, $this->category());
        $order = Order::fromItem($buyer->student->buyer, $item, 1);

        foreach (['pending', 'accepted', 'in_progress', 'delivered'] as $status) {
            $order->forceFill(['orderStatus' => $status])->save();

            $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove")
                ->assertRedirect(route('admin.items.show', $item))
                ->assertSessionHas('problem', 'This item has 1 open order. Remove it once every order is completed or cancelled.');

            $this->assertSame('visible', $item->fresh()->moderationStatus, $status);
        }

        // The page shows the hold tag instead of the button and its dialog.
        $this->actingAs($admin)->get("/admin/items/{$item->itemID}")
            ->assertOk()
            ->assertSee('class="admin-hold-tag"', false)
            ->assertSee('Remove it once every order is completed or cancelled.')
            ->assertDontSee('<dialog id="removeItemDialog"', false);

        // Direct model calls are held to the same rule.
        try {
            $item->fresh()->removeByAdmin();
            $this->fail('An item with an open order was removed.');
        } catch (\RuntimeException $refusal) {
            $this->assertStringContainsString('1 open order', $refusal->getMessage());
        }

        $order->forceFill(['orderStatus' => 'cancelled'])->save();

        $this->actingAs($admin)->get("/admin/items/{$item->itemID}")
            ->assertSee('<dialog id="removeItemDialog"', false)
            ->assertDontSee('class="admin-hold-tag"', false);
        $this->actingAs($admin)->post("/admin/items/{$item->itemID}/remove")
            ->assertSessionHas('status');
        $this->assertSame('removed', $item->fresh()->moderationStatus);
    }

    // --- REVIEW MODERATION ---
    public function test_removing_review_hides_content_and_excludes_it_from_seller_rating(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $item = $this->item($seller, $this->category());
        $order = $this->completedOrder($buyer, $item);
        $review = $order->leaveReview(1, 'Abusive words here.')->refresh();

        $this->assertSame(1.0, $seller->student->seller->averageRating());
        $this->actingAs($admin)->post("/admin/reviews/{$review->reviewID}/remove")
            ->assertSessionHas('status');

        $this->assertDatabaseHas('reviews', ['reviewID' => $review->reviewID, 'reviewStatus' => 'removed']);
        $this->assertNull($seller->student->seller->averageRating());
        $this->assertSame(0, $seller->student->seller->reviewCount());

        $this->actingAs($buyer)->get("/orders/{$order->orderID}")
            ->assertSee('This review was removed by an administrator')
            ->assertDontSee('Abusive words here.')
            ->assertDontSee('Submit review');
        $this->actingAs($seller)->get("/selling/orders/{$order->orderID}")
            ->assertSee('This review was removed by an administrator')
            ->assertDontSee('Abusive words here.');

        $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", ['reviewRating' => 5])
            ->assertSessionHas('problem', 'This order already has a review.');
    }

    public function test_restoring_review_returns_it_to_rating_and_student_views(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $order = $this->completedOrder($buyer, $this->item($seller, $this->category()));
        $review = $order->leaveReview(4, 'Helpful seller.')->refresh();

        $this->actingAs($admin)->post("/admin/reviews/{$review->reviewID}/remove");
        $this->actingAs($admin)->post("/admin/reviews/{$review->reviewID}/restore")
            ->assertSessionHas('status');

        $this->assertSame(4.0, $seller->student->seller->averageRating());
        $this->actingAs($buyer)->get("/orders/{$order->orderID}")
            ->assertSee('Helpful seller.')
            ->assertDontSee('removed by an administrator');
        $this->actingAs($admin)->post("/admin/reviews/{$review->reviewID}/restore")
            ->assertSessionHas('problem', 'This review is already visible.');
    }

    public function test_admin_can_filter_reviews_and_user_text_is_escaped(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $first = $this->completedOrder($buyer, $this->item($seller, $this->category(), 'First item'));
        $first->leaveReview(1, '<script>alert("bad")</script> rude');
        $second = $this->completedOrder($buyer, $first->item);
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
            'categoryName' => 'Book Delivery', 'categoryType' => 'service', 'categoryIcon' => 'car',
        ])->assertRedirect(route('admin.categories.index'))->assertSessionHas('status');

        $category = Category::where('categorySlug', 'book-delivery')->firstOrFail();
        $this->actingAs($admin)->post("/admin/categories/{$category->categorySlug}", [
            'categoryName' => 'Library Delivery', 'categoryType' => 'service', 'categoryIcon' => 'box',
        ])->assertSessionHas('status', 'Category updated. Its URL stayed the same.');

        $category->refresh();
        $this->assertSame('Library Delivery', $category->categoryName);
        $this->assertSame('book-delivery', $category->categorySlug);
        $this->assertSame('box', $category->categoryIcon);
    }

    public function test_category_validation_rejects_duplicates_invalid_options_and_bad_shapes(): void
    {
        $admin = $this->admin();
        $printing = $this->category();
        $transport = $this->category('Transport', 'transport');

        $this->actingAs($admin)->post('/admin/categories', [
            'categoryName' => 'Printing', 'categoryType' => 'unknown', 'categoryIcon' => 'unsafe-icon',
        ])->assertSessionHasErrors(['categoryName', 'categoryType', 'categoryIcon']);

        $this->actingAs($admin)->post('/admin/categories', [
            'categoryName' => ['Printing'], 'categoryType' => ['service'], 'categoryIcon' => ['print'],
        ])->assertSessionHasErrors(['categoryName', 'categoryType', 'categoryIcon']);

        $this->actingAs($admin)->post("/admin/categories/{$transport->categorySlug}", [
            'categoryName' => $printing->categoryName, 'categoryType' => 'service', 'categoryIcon' => 'car',
        ])->assertSessionHasErrors(['categoryName'], null, 'category'.$transport->categoryID);

        $this->assertSame('Transport', $transport->fresh()->categoryName);
        $this->assertDatabaseCount('categories', 2);
    }

    public function test_admin_can_delete_unused_category_but_not_one_used_by_item_or_urgent_request(): void
    {
        $admin = $this->admin();
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', true);
        $usedByItem = $this->category('Printing', 'printing');
        $usedByUrgentRequest = $this->category('Transport', 'transport');
        $unused = $this->category('Books', 'books');
        $this->item($seller, $usedByItem);
        UrgentRequest::raise($buyer->student->buyer, $usedByUrgentRequest->categoryID, '5.00');

        $this->actingAs($admin)->post("/admin/categories/{$usedByItem->categorySlug}/delete")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/categories/{$usedByUrgentRequest->categorySlug}/delete")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/categories/{$unused->categorySlug}/delete")
            ->assertSessionHas('status', 'Unused category deleted.');

        $this->assertDatabaseHas('categories', ['categoryID' => $usedByItem->categoryID]);
        $this->assertDatabaseHas('categories', ['categoryID' => $usedByUrgentRequest->categoryID]);
        $this->assertDatabaseMissing('categories', ['categoryID' => $unused->categoryID]);
    }

    public function test_malformed_content_ids_are_not_found_and_get_requests_never_moderate(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', true);
        $item = $this->item($seller, $this->category());

        $this->actingAs($admin)->get("/admin/items/{$item->itemID}")->assertOk();
        $this->assertSame('visible', $item->fresh()->moderationStatus);

        $this->actingAs($admin)->get('/admin/items/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/reviews/not-a-number/remove')->assertNotFound();
        $this->actingAs($admin)->post('/admin/categories/does-not-exist/delete')->assertNotFound();
    }
}
