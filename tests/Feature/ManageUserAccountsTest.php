<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC22 View Users and UC23 Update Account Status. */
class ManageUserAccountsTest extends TestCase
{
    use RefreshDatabase;

    // --- FIXTURES ---
    private function admin(string $name = 'Encik Rahman', string $email = 'rahman@uitm.edu.my'): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password123']);
        $user->role = 'admin';
        $user->account_status = 'verified';
        $user->email_verified_at = now();
        $user->save();
        $user->admin()->create(['staff_id' => 'STAFF'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT)]);

        return $user->refresh();
    }

    private function student(
        string $name,
        string $matric,
        string $status = 'verified',
        bool $seller = false
    ): User {
        $user = User::create([
            'name' => $name,
            'email' => $matric.'@student.uitm.edu.my',
            'password' => 'password123',
        ]);
        $user->account_status = $status;
        $user->email_verified_at = $status === 'unverified' ? null : now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
        $student->buyer()->create([
            'default_delivery_location' => 'Kolej Mawar',
            'delivery_notes' => 'Meet at the lobby',
        ]);
        if ($seller) {
            $student->seller()->create(['is_available' => true]);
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
        $this->post('/admin/users/1/reinstate')->assertRedirect('/login');
    }

    public function test_students_cannot_view_or_change_accounts(): void
    {
        $student = $this->student('Aina Sofea', '2021000001');
        $target = $this->student('Mei Ling', '2021000002', 'unverified');

        $this->actingAs($student)->get('/admin/users')->assertForbidden();
        $this->actingAs($student)->get("/admin/users/{$target->id}")->assertForbidden();
        $this->actingAs($student)->post("/admin/users/{$target->id}/verify")->assertForbidden();

        $this->assertSame('unverified', $target->fresh()->account_status);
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

        foreach (['Aina', $verified->email, '2021000001', 'STAFF001'] as $term) {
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
            'name' => 'Printing', 'slug' => 'printing', 'icon' => 'print', 'type' => 'service',
        ]);
        $listing = $seller->student->seller->listings()->create([
            'category_id' => $category->id,
            'title' => 'Fast printing',
            'description' => 'Campus printing.',
            'price' => '0.20',
            'availability_status' => 'available',
        ]);
        Order::fromListing($buyer->student->buyer, $listing, 10);

        $this->actingAs($admin)->get("/admin/users/{$seller->id}")
            ->assertOk()
            ->assertSee('2021000001')
            ->assertSee('Buyer enabled')
            ->assertSee('Seller enabled')
            ->assertSee('Kolej Mawar')
            ->assertSee('Orders received')
            ->assertSee('<dialog id="suspendUserDialog"', false)
            ->assertDontSee('return confirm(', false);
    }

    public function test_user_controlled_profile_text_is_escaped(): void
    {
        $admin = $this->admin();
        $student = $this->student('<script>alert("x")</script>', '2021000001');

        $this->actingAs($admin)->get("/admin/users/{$student->id}")
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false);
    }

    // --- STATUS TRANSITIONS ---
    public function test_admin_can_verify_an_unverified_student(): void
    {
        $admin = $this->admin();
        $student = $this->student('Nurul Izzah', '2021000001', 'unverified');

        $this->actingAs($admin)->post("/admin/users/{$student->id}/verify")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account verified. The student may now log in.');

        $student->refresh();
        $this->assertSame('verified', $student->account_status);
        $this->assertNotNull($student->email_verified_at);
    }

    public function test_admin_can_suspend_a_verified_student_and_active_middleware_ejects_them(): void
    {
        $admin = $this->admin();
        $student = $this->student('Aina Sofea', '2021000001');

        $this->actingAs($admin)->post("/admin/users/{$student->id}/suspend")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account suspended. Any active session will end on its next request.');

        $this->assertSame('suspended', $student->fresh()->account_status);

        // actingAs() keeps the exact in-memory model supplied to it, so pass
        // the database-fresh account the real next HTTP request would load.
        $this->actingAs($student->fresh())->get('/browse')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_reinstate_a_suspended_student_who_can_then_log_in(): void
    {
        $admin = $this->admin();
        $student = $this->student('Aina Sofea', '2021000001', 'suspended');

        $this->actingAs($admin)->post("/admin/users/{$student->id}/reinstate")
            ->assertRedirect(route('admin.users.show', $student))
            ->assertSessionHas('status', 'Account reinstated. The student may log in again.');

        $this->assertSame('verified', $student->fresh()->account_status);

        $this->post('/logout');
        $this->post('/login', ['email' => $student->email, 'password' => 'password123'])
            ->assertRedirect('/browse');
        $this->assertAuthenticatedAs($student);
    }

    public function test_stale_or_invalid_status_actions_do_not_overwrite_current_state(): void
    {
        $admin = $this->admin();
        $verified = $this->student('Aina Sofea', '2021000001');
        $unverified = $this->student('Nurul Izzah', '2021000002', 'unverified');
        $suspended = $this->student('Sam Suspended', '2021000003', 'suspended');

        $this->actingAs($admin)->post("/admin/users/{$verified->id}/verify")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/users/{$unverified->id}/suspend")
            ->assertSessionHas('problem');
        $this->actingAs($admin)->post("/admin/users/{$suspended->id}/suspend")
            ->assertSessionHas('problem');

        $this->assertSame('verified', $verified->fresh()->account_status);
        $this->assertSame('unverified', $unverified->fresh()->account_status);
        $this->assertSame('suspended', $suspended->fresh()->account_status);
    }

    public function test_admin_accounts_cannot_be_verified_suspended_or_reinstated_through_uc17(): void
    {
        $admin = $this->admin();

        foreach (['verify', 'suspend', 'reinstate'] as $action) {
            $this->actingAs($admin)->post("/admin/users/{$admin->id}/{$action}")
                ->assertRedirect(route('admin.users.show', $admin))
                ->assertSessionHas('problem', 'Administrator accounts cannot be changed here.');
        }

        $this->assertSame('verified', $admin->fresh()->account_status);
    }

    public function test_get_requests_do_not_change_status_and_malformed_ids_are_not_found(): void
    {
        $admin = $this->admin();
        $student = $this->student('Nurul Izzah', '2021000001', 'unverified');

        $this->actingAs($admin)->get("/admin/users/{$student->id}")->assertOk();
        $this->assertSame('unverified', $student->fresh()->account_status);

        $this->actingAs($admin)->get('/admin/users/not-a-number')->assertNotFound();
        $this->actingAs($admin)->post('/admin/users/not-a-number/suspend')->assertNotFound();
    }
}
