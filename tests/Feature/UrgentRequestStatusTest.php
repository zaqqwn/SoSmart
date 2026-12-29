<?php

namespace Tests\Feature;

use App\Enums\UrgentRequestStatus;
use App\Models\Category;
use App\Models\UrgentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The one place that decides what status an urgent request shows.
 *
 * The rule exists twice on purpose: effectiveStatus() for a loaded request and
 * withStatus() in SQL for lists and counts. These tests hold them together.
 */
class UrgentRequestStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every situation a request can be in:
     * [stored status, minutes until the deadline, order status or null, status shown].
     */
    private const SITUATIONS = [
        'waiting for a seller'            => ['active',   3,  null,          UrgentRequestStatus::Active],
        'time ran out, row still active'  => ['active',   -1, null,          UrgentRequestStatus::Expired],
        'stored as expired'               => ['expired',  -1, null,          UrgentRequestStatus::Expired],
        'accepted, waiting for payment'   => ['accepted', 3,  'accepted',    UrgentRequestStatus::Accepted],
        'accepted, deadline since passed' => ['accepted', -1, 'in_progress', UrgentRequestStatus::Accepted],
        'accepted and completed'          => ['accepted', -1, 'completed',   UrgentRequestStatus::Accepted],
        'order cancelled in time'         => ['accepted', 3,  'cancelled',   UrgentRequestStatus::Cancelled],
        'order cancelled later'           => ['accepted', -1, 'cancelled',   UrgentRequestStatus::Cancelled],
    ];

    private User $buyer;

    private User $seller;

    private Category $printing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);
        $this->buyer  = $this->student('Arif Iskandar', '2021000001');
        $this->seller = $this->student('Aina Sofea', '2021000002');
        $this->seller->student->seller()->create(['qrCodePath' => 'qr/test.png'])->items()->create([
            'categoryID' => $this->printing->categoryID, 'itemTitle' => 'A4 Printing', 'itemDesc' => 'Black and white.', 'itemPrice' => '0.10',
        ]);
    }

    private function student(string $name, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $matric.'@student.uitm.edu.my', 'userPass' => 'password123']);
        $user->accountStatus  = 'verified';
        $user->userVerifiedAt = now();
        $user->save();
        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    private function admin(): User
    {
        $admin = User::create(['userName' => 'Admin', 'userEmail' => 'admin@uitm.edu.my', 'userPass' => 'password123']);
        $admin->role = 'admin';
        $admin->accountStatus = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();

        return $admin;
    }

    /** A real request, accepted through the real method when it needs an order. */
    private function situation(string $name): UrgentRequest
    {
        [$stored, $minutes, $orderStatus] = self::SITUATIONS[$name];

        $request = UrgentRequest::raise($this->buyer->student->buyer, $this->printing->categoryID, '5.00', $name);

        if ($orderStatus !== null) {
            $order = $request->acceptBy($this->seller->student->seller);
            $this->assertSame('accepted', $request->urgentReqStatus);
            $order->forceFill(['orderStatus' => $orderStatus])->save();
        }

        $request->forceFill(['urgentReqStatus' => $stored, 'urgentReqExpiresAt' => now()->addMinutes($minutes)])->save();

        return $request->fresh();
    }

    public function test_each_situation_shows_one_status_and_sql_agrees(): void
    {
        foreach (self::SITUATIONS as $name => [, , , $expected]) {
            $request = $this->situation($name);

            $this->assertSame($expected, $request->effectiveStatus(), $name);
            $this->assertSame($expected === UrgentRequestStatus::Active, $request->isActive(), $name);

            foreach (UrgentRequestStatus::cases() as $status) {
                $this->assertSame(
                    $status === $expected,
                    UrgentRequest::withStatus($status)->whereKey($request->urgentReqID)->exists(),
                    "{$name}: the {$status->value} filter"
                );
            }
        }
    }

    public function test_the_counts_add_up_to_every_request(): void
    {
        foreach (array_keys(self::SITUATIONS) as $name) {
            $this->situation($name);
        }

        $expected = ['active' => 1, 'accepted' => 3, 'cancelled' => 2, 'expired' => 2];

        $this->assertSame($expected, UrgentRequest::statusCounts(UrgentRequest::query()));
        $this->assertSame($expected, UrgentRequest::statusCounts($this->buyer->student->buyer->urgentRequests()));
        $this->assertSame(UrgentRequest::count(), array_sum($expected));
    }

    public function test_buyer_and_admin_tabs_use_the_same_words_and_show_the_same_requests(): void
    {
        foreach (array_keys(self::SITUATIONS) as $name) {
            $this->situation($name);
        }

        $pages = [
            [$this->buyer, '/urgent-requests?filter='],
            [$this->admin(), '/admin/urgent-requests?status='],
        ];

        foreach ($pages as [$user, $url]) {
            foreach (UrgentRequestStatus::cases() as $status) {
                $page = $this->actingAs($user)->get($url.$status->value)->assertOk();

                $page->assertSeeInOrder(['All', 'Active', 'Accepted', 'Cancelled', 'Expired']);
                foreach (self::SITUATIONS as $name => [, , , $shown]) {
                    $shown === $status ? $page->assertSee($name) : $page->assertDontSee($name);
                }
            }
        }
    }

    public function test_an_old_closed_link_opens_the_default_tab(): void
    {
        $this->situation('waiting for a seller');

        $this->actingAs($this->buyer)->get('/urgent-requests?filter=closed')
            ->assertOk()->assertViewHas('filter', 'active');
        $this->actingAs($this->buyer)->get('/urgent-requests?filter[]=accepted')
            ->assertOk()->assertViewHas('filter', 'active');
        $this->actingAs($this->admin())->get('/admin/urgent-requests?status=closed')
            ->assertOk()->assertViewHas('statusFilter', 'all');
    }

    public function test_the_admin_page_shows_one_status(): void
    {
        $request = $this->situation('order cancelled later');

        $this->actingAs($this->admin())->get("/admin/urgent-requests/{$request->urgentReqID}")
            ->assertOk()
            ->assertSeeInOrder(['<dt>Status</dt>', '<dd>Cancelled</dd>'], false)
            ->assertDontSee('Stored status')
            ->assertDontSee('Effective status');
    }
}
