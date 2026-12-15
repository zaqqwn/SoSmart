<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC15 Leave Review. */
class LeaveReviewTest extends TestCase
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

    // --- FIXTURES ---
    private function student(string $name, string $matric, bool $seller = false): User
    {
        $email = strtolower(str_replace(' ', '', $name)).'@student.uitm.edu.my';
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'password123']);
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);
        if ($seller) {
            $student->seller()->create([]);
        }

        return $user->refresh();
    }

    private function order(User $buyer, User $seller, string $status = 'completed'): Order
    {
        $item = $seller->student->seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle' => 'Report Printing',
            'itemDesc' => 'Black and white printing.',
            'itemPrice' => '4.00',
        ]);

        $order = Order::fromItem($buyer->student->buyer, $item, 1);
        $order->forceFill(['orderStatus' => $status])->save();

        return $order->refresh();
    }

    // --- FORM VISIBILITY ---
    public function test_completed_order_shows_accessible_one_to_five_star_form(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $order = $this->order($buyer, $seller);

        $response = $this->actingAs($buyer)->get("/orders/{$order->orderID}");

        $response->assertOk()
            ->assertSee('How was Aina Sofea?')
            ->assertSee('One review per completed order')
            ->assertSee('name="reviewRating" value="1"', false)
            ->assertSee('name="reviewRating" value="5"', false)
            ->assertSee('name="reviewDesc"', false)
            ->assertSee(route('reviews.store', $order), false)
            ->assertSee('Your review is final after submission.');
    }

    public function test_review_form_does_not_appear_before_completion_or_on_cancelled_order(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);

        foreach (['pending', 'accepted', 'in_progress', 'delivered', 'cancelled'] as $status) {
            $order = $this->order($buyer, $seller, $status);

            $this->actingAs($buyer)->get("/orders/{$order->orderID}")
                ->assertOk()
                ->assertDontSee('Submit review');
        }
    }

    // --- VALIDATION AND OWNERSHIP ---
    public function test_rating_is_required_whole_and_between_one_and_five(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $order = $this->order($buyer, $seller);

        foreach ([null, 0, 6, '4.5', ['5']] as $badRating) {
            $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", [
                'reviewRating' => $badRating,
            ])->assertSessionHasErrors('reviewRating');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_written_review_is_optional_but_limited_to_one_thousand_characters(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $tooLongOrder = $this->order($buyer, $seller);

        $this->actingAs($buyer)->post("/orders/{$tooLongOrder->orderID}/review", [
            'reviewRating' => 4,
            'reviewDesc' => str_repeat('x', 1001),
        ])->assertSessionHasErrors('reviewDesc');

        $optionalOrder = $this->order($buyer, $seller);
        $this->actingAs($buyer)->post("/orders/{$optionalOrder->orderID}/review", [
            'reviewRating' => 4,
            'reviewDesc' => '',
        ])->assertRedirect(route('orders.show', $optionalOrder));

        $this->assertDatabaseCount('reviews', 1);
        $this->assertNull(Review::firstOrFail()->reviewDesc);
    }

    public function test_guest_admin_seller_and_another_buyer_cannot_review_the_order(): void
    {
        $owner = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $otherBuyer = $this->student('Mei Ling', '2021000003');
        $order = $this->order($owner, $seller);
        $url = "/orders/{$order->orderID}/review";

        $this->post($url, ['reviewRating' => 5])->assertRedirect('/login');
        $this->actingAs($otherBuyer)->post($url, ['reviewRating' => 5])->assertNotFound();
        $this->actingAs($seller)->post($url, ['reviewRating' => 5])->assertNotFound();

        $admin = User::create(['userName' => 'Admin', 'userEmail' => 'admin@uitm.edu.my', 'userPass' => 'password123']);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();
        $this->actingAs($admin)->post($url, ['reviewRating' => 5])->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_non_completed_order_is_rejected_even_by_its_buyer(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);

        foreach (['pending', 'accepted', 'in_progress', 'delivered', 'cancelled'] as $status) {
            $order = $this->order($buyer, $seller, $status);
            $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", ['reviewRating' => 5])
                ->assertRedirect(route('orders.show', $order))
                ->assertSessionHas('problem', 'Only a completed order can be reviewed.');
        }

        $this->assertDatabaseCount('reviews', 0);
    }

    // --- SUCCESS AND FINALITY ---
    public function test_buyer_can_submit_review_and_untrusted_ownership_fields_are_ignored(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $other = $this->student('Mei Ling', '2021000003', seller: true);
        $order = $this->order($buyer, $seller);

        $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", [
            'reviewRating' => 5,
            'reviewDesc' => 'Fast, careful, and easy to deal with.',
            'orderID' => 999,
            'buyerID' => $other->userID,
            'sellerID' => $other->userID,
            'reviewDate' => now()->subYear()->toDateTimeString(),
        ])->assertRedirect(route('orders.show', $order))
          ->assertSessionHas('status');

        $review = Review::firstOrFail();
        $this->assertSame($order->orderID, $review->orderID);
        $this->assertSame(5, $review->reviewRating);
        $this->assertSame('Fast, careful, and easy to deal with.', $review->reviewDesc);
        $this->assertNotNull($review->reviewDate);
        $this->assertSame($buyer->userID, $review->buyer()?->buyerID);
        $this->assertSame($seller->userID, $review->seller()?->sellerID);
    }

    public function test_second_stale_submission_cannot_replace_the_first_review(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $order = $this->order($buyer, $seller);

        $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", [
            'reviewRating' => 5, 'reviewDesc' => 'Original review',
        ]);

        $this->actingAs($buyer)->post("/orders/{$order->orderID}/review", [
            'reviewRating' => 1, 'reviewDesc' => 'Replacement attempt',
        ])->assertSessionHas('problem', 'This order already has a review.');

        $this->assertDatabaseCount('reviews', 1);
        $review = Review::firstOrFail();
        $this->assertSame(5, $review->reviewRating);
        $this->assertSame('Original review', $review->reviewDesc);
    }

    public function test_submitted_review_replaces_form_with_read_only_summary(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $order = $this->order($buyer, $seller);
        $order->leaveReview(4, '<script>alert("unsafe")</script> Helpful seller.');

        $this->actingAs($buyer)->get("/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Your review')
            ->assertSee('★★★★☆')
            ->assertSee('4/5')
            ->assertSee('&lt;script&gt;alert(&quot;unsafe&quot;)&lt;/script&gt; Helpful seller.', false)
            ->assertDontSee('<script>alert("unsafe")</script>', false)
            ->assertDontSee('Submit review');
    }

    public function test_seller_can_read_review_on_their_order_detail(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');
        $seller = $this->student('Aina Sofea', '2021000002', seller: true);
        $order = $this->order($buyer, $seller);
        $order->leaveReview(3, 'Completed correctly, but a little late.');

        $this->actingAs($seller)->get("/selling/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Buyer review')
            ->assertSee('★★★☆☆')
            ->assertSee('Completed correctly, but a little late.');
    }

    public function test_review_immediately_changes_the_sellers_derived_rating(): void
    {
        $firstBuyer = $this->student('Arif Iskandar', '2021000001');
        $secondBuyer = $this->student('Mei Ling', '2021000002');
        $seller = $this->student('Aina Sofea', '2021000003', seller: true);
        $first = $this->order($firstBuyer, $seller);
        $second = $this->order($secondBuyer, $seller);

        $first->leaveReview(5, 'Excellent.');
        $second->leaveReview(3, 'Good.');

        $this->assertSame(4.0, $seller->student->seller->averageRating());
        $this->assertSame(2, $seller->student->seller->reviewCount());
    }

    public function test_malformed_order_identifier_is_not_found(): void
    {
        $buyer = $this->student('Arif Iskandar', '2021000001');

        $this->actingAs($buyer)->post('/orders/not-a-number/review', ['reviewRating' => 5])
            ->assertNotFound();
    }
}
