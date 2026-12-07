<?php

namespace Tests\Feature;

use App\Enums\OrderStep;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

/**
 * The one place that decides where an order is and whose move it is.
 *
 * Order::step() turns the order status and its payment status into one of
 * eight moments. Every order screen (header word, list-row line, lights,
 * next-step panel, buttons) and the Selling badge query read from it.
 */
class OrderStepTest extends TestCase
{
    use RefreshDatabase;

    private User $arif;

    private User $danish;

    private Listing $listing;

    /**
     * Every moment an order can be in, with how to build it:
     * [order status, payment status or null, step, whose move, light (1-5) or null].
     */
    private const MOMENTS = [
        ['pending',     null,       OrderStep::Placed,          'seller', 1],
        ['accepted',    null,       OrderStep::AwaitingPayment, 'buyer',  2],
        ['accepted',    'pending',  OrderStep::ReceiptToCheck,  'seller', 2],
        ['accepted',    'rejected', OrderStep::ReceiptRejected, 'buyer',  2],
        ['in_progress', 'verified', OrderStep::InProgress,      'seller', 3],
        ['delivered',   'verified', OrderStep::Delivered,       'buyer',  4],
        ['completed',   'verified', OrderStep::Completed,       null,     5],
        ['cancelled',   null,       OrderStep::Cancelled,       null,     null],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create([
            'name' => 'Printing', 'slug' => 'printing', 'icon' => 'print', 'type' => 'service',
        ]);

        $this->arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
        $this->danish = $this->student('Danish Haikal', 'danish@student.uitm.edu.my', '2021334455');
        $this->danish->student->seller()->create(['qr_code_path' => 'qr/danish.png']);

        $this->listing = $this->danish->student->seller->listings()->create([
            'category_id' => $category->id,
            'title'       => 'Cheap Printing',
            'description' => 'Black and white A4.',
            'price'       => '0.10',
        ]);
    }

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'secret1234']);
        $user->account_status    = 'verified';
        $user->email_verified_at = now();
        $user->save();

        $student = $user->student()->create(['matric_no' => $matric]);
        $student->buyer()->create([]);

        return $user->refresh();
    }

    private function order(string $status, ?string $paymentStatus): Order
    {
        $order = Order::fromListing($this->arif->student->buyer, $this->listing, 10);
        $order->forceFill(['status' => $status])->save();

        if ($paymentStatus !== null) {
            $payment = $order->payment()->create(['receipt_path' => 'receipts/test.jpg']);
            $payment->forceFill(['status' => $paymentStatus])->save();
        }

        return $order->fresh(['payment']);
    }

    public function test_each_order_and_payment_combination_is_exactly_one_step(): void
    {
        foreach (self::MOMENTS as [$status, $payment, $step]) {
            $this->assertSame($step, $this->order($status, $payment)->step(), "{$status} / ".($payment ?? 'no payment'));
        }
    }

    public function test_each_step_knows_whose_move_it_is_and_its_light(): void
    {
        foreach (self::MOMENTS as [, , $step, $whoseMove, $light]) {
            $this->assertSame($whoseMove, $step->whoseMove(), $step->name);
            $this->assertSame($light, $step->light(), $step->name);
        }
    }

    public function test_the_buyer_and_seller_action_checks_follow_the_step(): void
    {
        foreach (self::MOMENTS as [$status, $payment, , $whoseMove]) {
            $order = $this->order($status, $payment);
            $this->assertSame($whoseMove === 'buyer', $order->needsBuyerAction(), "buyer: {$status}");
            $this->assertSame($whoseMove === 'seller', $order->needsSellerAction(), "seller: {$status}");
        }
    }

    /** The Selling badge counts in SQL, so it cannot call step(). It must still agree. */
    public function test_the_selling_badge_query_agrees_with_the_step(): void
    {
        $expected = [];
        foreach (self::MOMENTS as [$status, $payment, , $whoseMove]) {
            $order = $this->order($status, $payment);
            if ($whoseMove === 'seller') {
                $expected[] = $order->id;
            }
        }

        $this->assertEqualsCanonicalizing($expected, Order::query()->needsSellerAction()->pluck('id')->all());
    }

    /** A missing line would print the translation key on a real order page. */
    public function test_every_step_has_its_words_for_both_viewers(): void
    {
        foreach (OrderStep::cases() as $step) {
            foreach (['buyer', 'seller'] as $viewer) {
                foreach (['word', 'row', 'panel'] as $part) {
                    $this->assertTrue(Lang::has("order-steps.{$viewer}.{$step->value}.{$part}"), "{$viewer}.{$step->value}.{$part}");
                }
            }
        }
    }

    public function test_the_words_are_filled_in_for_the_viewer(): void
    {
        $order = $this->order('accepted', null);

        $buyer = $order->stepWords('buyer');
        $this->assertSame('Pay Danish', $buyer['word']);
        $this->assertSame('pay RM1.00 and upload the receipt.', $buyer['row']);
        $this->assertTrue($buyer['yours']);

        $seller = $order->stepWords('seller');
        $this->assertSame('Waiting for payment', $seller['word']);
        $this->assertSame('Waiting for Arif Iskandar to pay.', $seller['row']);
        $this->assertFalse($seller['yours']);

        // Nobody has a move on a finished order, so its row prints nothing.
        $this->assertNull($this->order('completed', 'verified')->stepWords('buyer')['row']);
    }
}
