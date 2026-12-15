<?php

namespace Tests\Feature;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The top of every signed-in page: header, then any sub-navigation, then any
 * message, then the page heading. No separate area label is printed, because
 * the active navigation item already names the area.
 */
class PageTopLayoutTest extends TestCase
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

    private function student(string $name, string $email, string $matric, ?string $qr = null): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $student = $user->student()->create(['matricNo' => $matric]);
        $student->buyer()->create([]);

        if ($qr !== null) {
            $student->seller()->create(['qrCodePath' => $qr]);
        }

        return $user->refresh();
    }

    private function seller(): User
    {
        return $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', 'qr/danish.png');
    }

    public function test_no_area_label_is_printed_above_signed_in_pages(): void
    {
        $seller = $this->seller();

        foreach (['/browse', '/orders', '/selling', '/selling/orders', '/urgent-requests', '/profile'] as $page) {
            $this->actingAs($seller)->get($page)->assertOk()
                ->assertDontSee('section-context', false)
                ->assertDontSee('Seller workspace')
                ->assertDontSee('Find a little help on campus.');
        }
    }

    public function test_selling_tabs_come_before_the_message_and_the_heading(): void
    {
        $this->actingAs($this->seller())
            ->withSession(['status' => 'Order declined. Nothing has been charged.'])
            ->get('/selling/orders')
            ->assertOk()
            ->assertSeeInOrder([
                'class="subnav"',
                'Order declined. Nothing has been charged.',
                '<h1>Incoming orders</h1>',
                'aria-label="Filter orders"',
            ], false);
    }

    public function test_the_current_selling_tab_is_marked_for_screen_readers(): void
    {
        $seller = $this->seller();

        // aria-current, then one icon, then the tab's own words. The tempered
        // pattern stops at the first </svg>, so it cannot match across links.
        $current = fn (string $label) => '/aria-current="page"\s*>\s*<svg(?:(?!<\/svg>).)*<\/svg>\s*'.$label.'/s';

        $items = $this->actingAs($seller)->get('/selling')->assertOk()
            ->assertSee('<h1>My items</h1>', false)
            ->getContent();
        $this->assertMatchesRegularExpression($current('My items'), $items);
        $this->assertDoesNotMatchRegularExpression($current('Incoming orders'), $items);

        $orders = $this->actingAs($seller)->get('/selling/orders')->assertOk()->getContent();
        $this->assertMatchesRegularExpression($current('Incoming orders'), $orders);
        $this->assertDoesNotMatchRegularExpression($current('My items'), $orders);
    }

    public function test_a_buyer_who_does_not_sell_gets_no_lone_urgent_tab(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        $this->actingAs($buyer)->get('/urgent-requests')->assertOk()
            ->assertDontSee('subnav-urgent-request', false)
            ->assertSee('<h1>Urgent requests</h1>', false)
            ->assertDontSee('Five-minute network');
    }

    public function test_urgent_request_list_pages_share_the_amber_tabs_but_the_detail_page_does_not(): void
    {
        $seller = $this->seller();

        foreach (['/urgent-requests', '/urgent-requests/available'] as $page) {
            $this->actingAs($seller)->get($page)->assertOk()
                ->assertSee('subnav subnav-urgent-request', false)
                ->assertSeeInOrder(['subnav-urgent-request', 'urgent-request-hero'], false);
        }

        $urgentRequest = UrgentRequest::raise($seller->student->buyer, $this->printing->categoryID, '5.00', 'Need 20 pages.');

        $this->actingAs($seller)->get("/urgent-requests/{$urgentRequest->urgentReqID}")->assertOk()
            ->assertDontSee('class="subnav', false)
            ->assertSee('My urgent requests');
    }

    public function test_pages_outside_selling_and_urgent_request_print_no_sub_navigation(): void
    {
        $buyer = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');

        foreach (['/browse', '/orders', '/profile'] as $page) {
            $this->actingAs($buyer)->get($page)->assertOk()
                ->assertDontSee('class="subnav', false);
        }
    }
}
