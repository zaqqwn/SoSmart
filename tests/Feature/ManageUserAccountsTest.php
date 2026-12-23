<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC26 View Users and UC27 Update Account Status. */
class ManageUserAccountsTest extends TestCase
{
    use RefreshDatabase;

    // --- FIXTURES ---
    private function admin(string $name = 'Encik Rahman', string $email = 'rahman@uitm.edu.my'): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'password123']);
        $user->role = 'admin';
        $user->accountStatus = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $user->admin()->create(['staffID' => 'STAFF'.str_pad((string) $user->userID, 3, '0', STR_PAD_LEFT)]);

        return $user->refresh();
    }

    private function student(
        string $name,
        string $matric,
        string $status = 'verified',
        bool $seller = false
    ): User {
        $user = User::create([
            'userName' => $name,
            'userEmail' => $matric.'@student.uitm.edu.my',
            'userPass' => 'password123',
        ]);
        $user->accountStatus = $status;
        $user->userVerifiedAt = $status === 'unverified' ? null : now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([
            'defaultLocation' => 'Kolej Mawar',
            'deliveryNotes' => 'Meet at the lobby',
        ]);
        if ($seller) {
            $student->seller()->create(['isAvailable' => true]);
        }

        return $user->refresh();
    }

    // --- ACCESS CONTROL ---
    public function test_guests_are_sent_to_login_for_all_user_administration_routes(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/users/1')->assertRedirect('/login');
        $this->post('/admin/users/1/verify')->assertRedirect('/login');
        $this->post('/admin/users/1/suspend')->assertRedirect('/login');
        $this->post('/admin/users/1/reactivate')->assertRedirect('/login');
    }

    public function test_students_cannot_view_or_change_accounts(): void
    {
        $student = $this->student('Aina Sofea', '2021000001');
        $target = $this->student('Mei Ling', '2021000002', 'unverified');

        $this->actingAs($student)->get('/admin/users')->assertForbidden();
        $this->actingAs($student)->get("/admin/users/{$target->userID}")->assertForbidden();
        $this->actingAs($student)->post("/admin/users/{$target->userID}/verify")->assertForbidden();

        $this->assertSame('unverified', $target->fresh()->accountStatus);
    }

    // --- DIRECTORY, SEARCH AND PROFILE ---
    public function test_admin_can_filter_and_search_by_name_email_matric_and_staff_id(): void
    {
        $admin = $this->admin();
        $verified = $this->student('Aina Sofea', '2021000001');
        $unverified = $this->student('Nurul Izzah', '2021000002', 'unverified');
        $suspended = $this->student('Sam Suspended', '2021000003', 'suspended');

        $this->actingAs($admin)->get('/admin/users?status=unverified')
            ->assertOk()
            ->assertSee('Nurul Izzah')
            ->assertDontSee('Aina Sofea')
            ->assertDontSee('Sam Suspended');

        foreach (['Aina', $verified->userEmail, '2021000001', 'STAFF001'] as $term) {
            $this->actingAs($admin)->get('/admin/users?q='.urlencode($term))
                ->assertOk()
                ->assertSee($term === 'STAFF001' ? 'Encik Rahman' : 'Aina Sofea');
        }

        $this->actingAs($admin)->get('/admin/users')
            ->assertSee('All')
            ->assertSee('Verified')
            ->assertSee('Unverified')
            ->assertSee('Suspended')
            ->assertDontSee('Add user');
    }

    public function test_user_pages_are_labelled_without_manage_because_admins_cannot_create_or_delete_users(): void
    {
        $this->actingAs($this->admin())->get('/admin/users')
            ->assertOk()
            ->assertSee('<h1>Users</h1>', false)
            ->assertDontSee('Manage users');
    }

    public function test_bad_filter_and_search_shapes_fall_back_without_a_server_error(): void
    {
        $admin = $this->admin();
        $this->student('Aina Sofea', '2021000001');

        $this->actingAs($admin)->get('/admin/users?status[]=verified&q[]=Aina')
            ->assertOk()
            ->assertSee('Aina Sofea');

        $this->actingAs($admin)->get('/admin/users?status=unknown')
            ->assertOk()
            ->assertSee('Aina Sofea');
    }

    public function test_user_directory_paginates_every_ten_accounts_and_keeps_filters(): void
    {
        $admin = $this->admin();

        foreach (range('A', 'J') as $index => $letter) {
            $this->student('Student '.$letter, (string) (2021000001 + $index));
        }

        $firstPage = $this->actingAs($admin)->get('/admin/users?status=verified');
        $firstPage->assertOk()
            ->assertViewHas('users', fn ($users) => $users->perPage() === 10 && $users->count() === 10)
            ->assertDontSee('Student J')
            ->assertSee('status=verified', false)
            ->assertSee('page=2', false);

        $this->actingAs($admin)->get('/admin/users?status=verified&page=2')
            ->assertOk()
            ->assertSee('Student J');
    }

    public function test_admin_profile_shows_identity_roles_activity_and_themed_action(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $category = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
        $item = $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle' => 'Fast printing',
            'itemDesc' => 'Campus printing.',
            'itemPrice' => '0.20',
            'availabilityStatus' => 'available',
        ]);
        $order = Order::fromItem($buyer->student->buyer, $item, 10);

        // The pending order holds the Suspend action back.
        $this->actingAs($admin)->get("/admin/users/{$seller->userID}")
            ->assertOk()
            ->assertSee('2021000001')
            ->assertSee('Buyer enabled')
            ->assertSee('Seller enabled')
            ->assertSee('Kolej Mawar')
            ->assertSee('Orders received')
            ->assertSee('class="admin-hold-tag"', false)
            ->assertDontSee('<dialog id="suspendUserDialog"', false);

        // Once it closes, the themed dialog replaces the tag.
        $order->cancel();

        $this->actingAs($admin)->get("/admin/users/{$seller->userID}")
            ->assertOk()
            ->assertSee('<dialog id="suspendUserDialog"', false)
            ->assertDontSee('class="admin-hold-tag"', false)
            ->assertDontSee('return confirm(', false);
    }

    public function test_user_controlled_profile_text_is_escaped(): void
    {
        $admin = $this->admin();
        $student = $this->student('<script>alert("x")</script>', '2021000001');

        $this->actingAs($admin)->get("/admin/users/{$student->userID}")
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false);
    }

    // --- STATUS TRANSITIONS ---
    public function test_admin_can_verify_an_unverified_student(): void
    {
        $admin = $this->admin();
        $student = $this->student('Nurul Izzah', '2021000001', 'unverified');

        $this->actingAs($admin)->post("/admin/users/{$student->userID}/verify")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account verified. The student may now log in.');

        $student->refresh();
        $this->assertSame('verified', $student->accountStatus);
        $this->assertNotNull($student->userVerifiedAt);
    }

    public function test_admin_can_suspend_a_verified_student_and_active_middleware_ejects_them(): void
    {
        $admin = $this->admin();
        $student = $this->student('Aina Sofea', '2021000001');

        $this->actingAs($admin)->post("/admin/users/{$student->userID}/suspend")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account suspended. Any active session will end on its next request.');

        $this->assertSame('suspended', $student->fresh()->accountStatus);

        // actingAs() keeps the exact in-memory model supplied to it, so pass
        // the database-fresh account the real next HTTP request would load.
        $this->actingAs($student->fresh())->get('/browse')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('loginID');
        $this->assertGuest();
    }

    public function test_admin_can_reactivate_a_suspended_student_who_can_then_log_in(): void
    {
        $admin = $this->admin();
        $student = $this->student('Aina Sofea', '2021000001', 'suspended');

        $this->actingAs($admin)->post("/admin/users/{$student->userID}/reactivate")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account reactivated. The student may log in again.');

        $this->assertSame('verified', $student->fresh()->accountStatus);

        $this->post('/logout');
        $this->post('/login', ['loginID' => $student->student->matricNo, 'userPass' => 'password123'])
            ->assertRedirect('/browse');
        $this->assertAuthenticatedAs($student);
    }

    /**
     * Suspension ends the student's session, so an order they are part of
     * would stall at their next step. Every open status, on either side of
     * the order, holds suspension back until the order closes.
     */
    public function test_a_student_with_an_open_order_on_either_side_cannot_be_suspended(): void
    {
        $admin = $this->admin();
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $category = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
        $item = $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle' => 'Fast printing',
            'itemDesc' => 'Campus printing.',
            'itemPrice' => '0.20',
            'availabilityStatus' => 'available',
        ]);
        $order = Order::fromItem($buyer->student->buyer, $item, 10);

        foreach (['pending', 'accepted', 'in_progress', 'delivered'] as $status) {
            $order->forceFill(['orderStatus' => $status])->save();

            foreach ([$seller, $buyer] as $party) {
                $this->actingAs($admin)->post("/admin/users/{$party->userID}/suspend")
                    ->assertRedirect(route('admin.users.show', $party))
                    ->assertSessionHas('problem', 'This student has 1 open order. Suspend the account once every order is completed or cancelled.');

                $this->assertSame('verified', $party->fresh()->accountStatus, "{$status}: {$party->userName}");
            }
        }

        // The page shows the same reason, with a way to the orders, and no dialog.
        $this->actingAs($admin)->get("/admin/users/{$buyer->userID}")
            ->assertOk()
            ->assertSee('Suspend the account once every order is completed or cancelled.')
            ->assertSee(route('admin.orders.index', ['q' => $buyer->userEmail]), false)
            ->assertDontSee('<dialog id="suspendUserDialog"', false);

        // A completed order no longer holds either party.
        $order->forceFill(['orderStatus' => 'completed'])->save();

        foreach ([$seller, $buyer] as $party) {
            $this->actingAs($admin)->post("/admin/users/{$party->userID}/suspend")
                ->assertSessionHas('status');
            $this->assertSame('suspended', $party->fresh()->accountStatus);
        }
    }

    public function test_the_suspension_rule_also_guards_direct_model_calls(): void
    {
        $seller = $this->student('Aina Sofea', '2021000001', seller: true);
        $buyer = $this->student('Arif Iskandar', '2021000002');
        $category = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
        $item = $seller->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle' => 'Fast printing',
            'itemDesc' => 'Campus printing.',
            'itemPrice' => '0.20',
            'availabilityStatus' => 'available',
        ]);
        $order = Order::fromItem($buyer->student->buyer, $item, 1);

        try {
            $seller->suspendByAdmin();
            $this->fail('A seller with an open order was suspended.');
        } catch (\RuntimeException $refusal) {
            $this->assertStringContainsString('1 open order', $refusal->getMessage());
        }
        $this->assertSame('verified', $seller->fresh()->accountStatus);

        // A cancelled order is closed too.
        $order->cancel();
        $seller->suspendByAdmin();
        $this->assertSame('suspended', $seller->fresh()->accountStatus);
    }

    public function test_stale_or_invalid_status_actions_do_not_overwrite_current_state(): void
    {
        $admin = $this->admin();
        $verified = $this->student('Aina Sofea', '2021000001');
        $unverified = $this->student('Nurul Izzah', '2021000002', 'unverified');
        $suspended = $this->student('Sam Suspended', '2021000003', 'suspended');

        $this->actingAs($admin)->post("/admin/users/{$verified->userID}/verify")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/users/{$unverified->userID}/suspend")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/users/{$suspended->userID}/suspend")
            ->assertSessionHas('problem');

        $this->assertSame('verified', $verified->fresh()->accountStatus);
        $this->assertSame('unverified', $unverified->fresh()->accountStatus);
        $this->assertSame('suspended', $suspended->fresh()->accountStatus);
    }

    public function test_admin_accounts_cannot_be_verified_suspended_or_reactivated_through_uc17(): void
    {
        $admin = $this->admin();

        foreach (['verify', 'suspend', 'reactivate'] as $action) {
            $this->actingAs($admin)->post("/admin/users/{$admin->userID}/{$action}")
                ->assertRedirect(route('admin.users.show', $admin))
                ->assertSessionHas('problem', 'Administrator accounts cannot be changed here.');
        }

        $this->assertSame('verified', $admin->fresh()->accountStatus);
    }

    public function test_get_requests_do_not_change_status_and_malformed_ids_are_not_found(): void
    {
        $admin = $this->admin();
        $student = $this->student('Nurul Izzah', '2021000001', 'unverified');

        $this->actingAs($admin)->get("/admin/users/{$student->userID}")->assertOk();
        $this->assertSame('unverified', $student->fresh()->accountStatus);

        $this->actingAs($admin)->get('/admin/users/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/users/not-a-number/suspend')->assertNotFound();
    }
}
