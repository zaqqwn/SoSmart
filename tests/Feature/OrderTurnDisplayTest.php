<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Whose move it is on the order lists and order pages.
 *
 * Amber (the needs-action row edge, "Your move:" and the is-yours panel)
 * means the reader has to act. A row waiting on the other person stays grey.
 * The status badge only names the stage, worded for the side reading it.
 */
class OrderTurnDisplayTest extends TestCase
{
    use RefreshDatabase;

    private User $arif;     // buyer

    private User $danish;   // seller

    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);

        $this->arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $this->danish = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455', 'qr/danish.png');

        $this->item = $this->danish->student->seller->items()->create([
            'categoryID' => $category->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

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

    /** $payment: null for no receipt, or the payment status to store. */
    private function order(string $status, ?string $payment = null): Order
    {
        $order = Order::fromItem($this->arif->student->buyer, $this->item, 10);

        if ($status !== 'pending') {
            $order->orderStatus = $status;
            $order->save();
        }

        if ($payment !== null) {
            $row = $order->payment()->create(['receiptPath' => 'receipts/r'.$order->orderID.'.png']);
            $row->paymentStatus = $payment;
            $row->save();
        }

        return $order->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | The buyer's turn rule
    |--------------------------------------------------------------------------
    */

    public function test_the_buyer_must_act_only_to_pay_re_upload_or_confirm_delivery(): void
    {
        $cases = [
            ['pending', null, false],
            ['accepted', null, true],        // pay and upload
            ['accepted', 'pending', false],  // the seller is checking it
            ['accepted', 'rejected', true],  // upload a new receipt
            ['in_progress', 'verified', false],
            ['delivered', 'verified', true], // confirm received
            ['completed', 'verified', false],
            ['cancelled', null, false],
        ];

        foreach ($cases as [$status, $payment, $expected]) {
            $this->assertSame(
                $expected,
                $this->order($status, $payment)->needsBuyerAction(),
                "{$status} / ".($payment ?? 'no receipt')
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Incoming orders (seller)
    |--------------------------------------------------------------------------
    */

    public function test_the_seller_sees_a_new_order_as_their_move(): void
    {
        $this->order('pending');

        $this->actingAs($this->danish)
            ->get('/selling/orders?filter=all')
            ->assertOk()
            ->assertSee('New order')
            ->assertDontSee('Waiting for seller')
            ->assertSee('needs-action', false)
            ->assertSee('<strong>Your move:</strong> accept or decline this order.', false);
    }

    public function test_a_seller_row_waiting_on_the_buyer_stays_neutral(): void
    {
        $this->order('accepted');
        $this->order('delivered', 'verified');

        $response = $this->actingAs($this->danish)->get('/selling/orders?filter=all')->assertOk();

        $response->assertSee('Waiting for Arif Iskandar to pay.')
            ->assertSee('Waiting for Arif Iskandar to confirm they received it.')
            ->assertDontSee('Your move:')
            ->assertDontSee('needs-action', false);
    }

    public function test_each_seller_move_has_its_own_instruction(): void
    {
        $this->order('accepted', 'pending');
        $this->order('in_progress', 'verified');
        $this->order('accepted', 'rejected');

        $response = $this->actingAs($this->danish)->get('/selling/orders?filter=all')->assertOk();

        $response->assertSee('check the payment receipt.')
            ->assertSee('do the job, then mark it delivered.')
            ->assertSee('Waiting for Arif Iskandar to upload a new receipt.');

        // Two of the three rows are the seller's move.
        $this->assertSame(2, preg_match_all('/order-row\s+needs-action/', $response->getContent()));
    }

    public function test_the_seller_order_page_badge_says_new_order(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->danish)
            ->get("/selling/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('New order')
            ->assertDontSee('Waiting for seller');
    }

    /*
    |--------------------------------------------------------------------------
    | My orders (buyer)
    |--------------------------------------------------------------------------
    */

    public function test_the_buyer_list_marks_payment_and_delivery_as_their_move(): void
    {
        $this->order('accepted');
        $this->order('delivered', 'verified');

        $response = $this->actingAs($this->arif)->get('/orders')->assertOk();

        $response->assertSee('<strong>Your move:</strong> pay RM1.00 and upload the receipt.', false)
            ->assertSee('<strong>Your move:</strong> confirm you received it.', false);

        $this->assertSame(2, preg_match_all('/order-row\s+needs-action/', $response->getContent()));
    }

    public function test_a_buyer_row_waiting_on_the_seller_stays_neutral(): void
    {
        $this->order('pending');
        $this->order('accepted', 'pending');
        $this->order('in_progress', 'verified');

        $this->actingAs($this->arif)->get('/orders')->assertOk()
            // The pending badge already says it; no second line repeats it.
            ->assertSee('Waiting for seller')
            ->assertDontSee('to accept.')
            ->assertSee('Waiting for Danish Haikal to check your receipt.')
            ->assertSee('Danish Haikal is working on it.')
            ->assertDontSee('Your move:')
            ->assertDontSee('needs-action', false);
    }

    public function test_an_empty_all_tab_reads_as_a_sentence(): void
    {
        $this->actingAs($this->arif)->get('/orders?filter=all')->assertOk()
            ->assertSee('You have not ordered anything yet.')
            // Empty pages open on a pasar malam drawing: an empty takeaway bag...
            ->assertSee('empty-scene-bag', false)
            ->assertDontSee('No all orders.');

        $this->actingAs($this->danish)->get('/selling/orders?filter=all')->assertOk()
            ->assertSee('Nobody has ordered from you yet.')
            // ...and for the seller, their stall with a bell on the counter.
            ->assertSee('empty-scene-bell', false)
            ->assertDontSee('No all orders.');
    }

    public function test_the_buyer_order_page_turns_amber_when_it_is_their_move(): void
    {
        $toPay = $this->order('accepted');
        $waiting = $this->order('pending');

        $page = $this->actingAs($this->arif)->get("/orders/{$toPay->orderID}")->assertOk()
            ->assertSee('<strong>Your move.</strong>', false);
        $this->assertMatchesRegularExpression('/next-step\s+is-yours/', $page->getContent());

        $this->actingAs($this->arif)->get("/orders/{$waiting->orderID}")->assertOk()
            ->assertDontSee('is-yours', false)
            ->assertDontSee('Your move.');
    }

    /*
    |--------------------------------------------------------------------------
    | The string of lights (partials/order-lights)
    |--------------------------------------------------------------------------
    */

    /** The bulb classes on a page, in order: '' (off), 'is-on' or 'is-now'. */
    private function bulbs(string $html, bool $mini = false): array
    {
        // The full string's class never contains order-lights-mini; the mini one's always does.
        $opening = $mini ? 'order-lights order-lights-mini[^"]*' : 'order-lights(?: (?!order-lights-mini)[^"]*)?';
        preg_match('/class="'.$opening.'"[\s\S]*?<\/ol>/', $html, $block);

        // class="bulb" or class="bulb is-on", never class="bulb-glass".
        preg_match_all('/class="bulb(?: ([^"]*))?"/', $block[0] ?? '', $found);

        return $found[1];
    }

    public function test_the_lights_are_lit_up_to_the_current_stage(): void
    {
        $accepted = $this->order('accepted');

        $html = $this->actingAs($this->arif)->get("/orders/{$accepted->orderID}")->assertOk()
            ->assertSee('Step 2 of 5', false)
            ->assertSee('Placed')
            ->assertSee('Delivered')
            // Placed has a real time; Accepted has none in the database, so it shows none.
            ->assertSee('class="bulb-time" datetime="'.$accepted->orderDate->toIso8601String().'"', false)
            ->getContent();

        $this->assertSame(['is-on', 'is-now', '', '', ''], $this->bulbs($html));

        // Paying is the buyer's move, so the string is marked for the peach bulb.
        $this->assertMatchesRegularExpression('/class="order-lights[^"]*is-yours/', $html);
    }

    public function test_a_completed_order_lights_the_whole_string_and_a_cancelled_one_is_dark(): void
    {
        $completed = $this->order('completed');
        $cancelled = $this->order('cancelled');

        $done = $this->actingAs($this->arif)->get("/orders/{$completed->orderID}")->assertOk()->getContent();
        $this->assertSame(array_fill(0, 5, 'is-on'), $this->bulbs($done));
        $this->assertMatchesRegularExpression('/class="order-lights[^"]*is-complete/', $done);

        $dark = $this->actingAs($this->arif)->get("/orders/{$cancelled->orderID}")->assertOk()
            ->assertSee('Cancelled before payment was verified.')
            ->getContent();
        $this->assertSame(array_fill(0, 5, ''), $this->bulbs($dark));
        $this->assertMatchesRegularExpression('/class="order-lights[^"]*is-cancelled/', $dark);
    }

    public function test_each_order_row_carries_a_small_string_for_both_sides(): void
    {
        $this->order('in_progress', 'verified');

        $buyerList = $this->actingAs($this->arif)->get('/orders')->assertOk()->getContent();
        $this->assertSame(['is-on', 'is-on', 'is-now', '', ''], $this->bulbs($buyerList, mini: true));

        $sellerList = $this->actingAs($this->danish)->get('/selling/orders')->assertOk()->getContent();
        $this->assertSame(['is-on', 'is-on', 'is-now', '', ''], $this->bulbs($sellerList, mini: true));
    }
}
