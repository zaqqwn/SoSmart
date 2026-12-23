<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\UrgentRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Telegram alerts (19 December 2026, phase 2): the 11 events that message a
 * buyer or seller, so nobody forgets an order or misses one.
 */
class TelegramAlertsTest extends TestCase
{
    use RefreshDatabase;

    private const BUYER_CHAT  = '111';
    private const SELLER_CHAT = '222';

    private User $buyer;
    private User $seller;
    private Category $printing;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram.token' => 'TEST-TOKEN', 'services.telegram.username' => 'SoSmartTestBot']);
        Http::fake(['*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);
        Storage::fake('local');
        Storage::fake('public');

        $this->buyer  = $this->student('Arif', '2021000002', self::BUYER_CHAT);
        $this->seller = $this->student('Danish', '2021000001', self::SELLER_CHAT);
        $seller = $this->seller->student->seller()->create(['qrCodePath' => 'qr/test.png']);

        $this->printing = Category::create(['categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryType' => 'service', 'categoryIcon' => 'print']);
        $this->item = $seller->items()->create([
            'categoryID' => $this->printing->categoryID, 'itemTitle' => 'A4 Printing', 'itemDesc' => 'Black and white', 'itemPrice' => '2.50',
        ]);
    }

    private function student(string $name, string $matric, ?string $chat): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $matric.'@student.uitm.edu.my', 'userPass' => 'password123']);
        $user->accountStatus  = 'verified';
        $user->userVerifiedAt = now();
        $user->telegramChatID = $chat;
        $user->save();
        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    private function order(string $status, bool $receipt = false): Order
    {
        $order = Order::fromItem($this->buyer->student->buyer, $this->item, 2);
        $order->orderStatus = $status;
        $order->save();

        if ($receipt) {
            $path = UploadedFile::fake()->image('receipt.png')->store('receipts', 'local');
            $order->payment()->create(['receiptPath' => $path]);
        }

        return $order->refresh();
    }

    private function assertMessage(string $chat, string $text): void
    {
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/sendMessage')
            && $r['chat_id'] === $chat
            && str_starts_with($r['text'], $text));
    }

    private function messagesTo(string $chat): int
    {
        return Http::recorded(fn (HttpRequest $r) => str_ends_with($r->url(), '/sendMessage') && $r['chat_id'] === $chat)->count();
    }

    /*
    |--------------------------------------------------------------------------
    | To the seller
    |--------------------------------------------------------------------------
    */

    public function test_new_order_alerts_the_seller(): void
    {
        $this->actingAs($this->buyer)->post("/items/{$this->item->itemID}/order", ['orderQuantity' => 2])
            ->assertSessionHas('status');

        $this->assertMessage(self::SELLER_CHAT, 'New order: A4 Printing x2 from Arif. Accept or decline it on SoSmart.');
        $this->assertSame(0, $this->messagesTo(self::BUYER_CHAT));
    }

    public function test_message_carries_a_link_to_the_order(): void
    {
        $this->actingAs($this->buyer)->post("/items/{$this->item->itemID}/order", ['orderQuantity' => 2]);
        $order = Order::first();

        Http::assertSent(fn (HttpRequest $r) => $r['chat_id'] === self::SELLER_CHAT
            && str_ends_with($r['text'], "\n".route('selling.orders.show', $order)));
    }

    public function test_payment_upload_alerts_the_seller(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/pay", [
            'receipt' => UploadedFile::fake()->image('transfer.png', 800, 1200),
        ])->assertSessionHas('status');

        $this->assertMessage(self::SELLER_CHAT, 'Arif uploaded a payment receipt for A4 Printing. Check it and verify the payment.');
    }

    public function test_cancel_alerts_the_seller(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/cancel")->assertSessionHas('status');

        $this->assertMessage(self::SELLER_CHAT, 'Arif cancelled the order for A4 Printing.');
    }

    public function test_confirming_receipt_alerts_the_seller(): void
    {
        $order = $this->order('delivered');

        $this->actingAs($this->buyer)->post("/orders/{$order->orderID}/received")->assertSessionHas('status');

        $this->assertMessage(self::SELLER_CHAT, 'Arif confirmed receiving A4 Printing. The order is complete.');
    }

    public function test_new_urgent_request_alerts_every_matching_seller_only(): void
    {
        $other = $this->student('Mei', '2021000003', '333'); // sells nothing in Printing

        $this->actingAs($this->buyer)->post('/urgent-requests', [
            'categoryID' => $this->printing->categoryID, 'urgentReqCompensation' => '5.00',
        ])->assertSessionHas('status');

        $this->assertMessage(self::SELLER_CHAT, 'New urgent request: Printing, RM5.00. The first seller to accept gets it. It closes in 5 minutes.');
        $this->assertSame(0, $this->messagesTo('333'));
        $this->assertSame(0, $this->messagesTo(self::BUYER_CHAT));
        $this->assertNotNull($other);
    }

    /*
    |--------------------------------------------------------------------------
    | To the buyer
    |--------------------------------------------------------------------------
    */

    public function test_accepting_alerts_the_buyer(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/accept")->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish accepted your order for A4 Printing. Pay RM5.00 with their DuitNow QR and upload the receipt.');
        $this->assertSame(0, $this->messagesTo(self::SELLER_CHAT));
    }

    public function test_declining_alerts_the_buyer(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/decline")->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish declined your order for A4 Printing. Nothing has been charged.');
    }

    public function test_verifying_payment_alerts_the_buyer(): void
    {
        $order = $this->order('accepted', receipt: true);

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/payment/verify", [
            'receipt_version' => $order->payment->receiptVersion(),
        ])->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish verified your payment for A4 Printing. They are working on it now.');
    }

    public function test_rejecting_payment_alerts_the_buyer(): void
    {
        $order = $this->order('accepted', receipt: true);

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/payment/reject", [
            'receipt_version' => $order->payment->receiptVersion(),
        ])->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish rejected your receipt for A4 Printing. Upload a new one on SoSmart.');
    }

    public function test_marking_delivered_alerts_the_buyer(): void
    {
        $order = $this->order('in_progress');

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/delivered")->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish marked A4 Printing as delivered. Confirm you received it on SoSmart.');
    }

    public function test_accepting_an_urgent_request_alerts_the_buyer(): void
    {
        $request = UrgentRequest::raise($this->buyer->student->buyer, $this->printing->categoryID, '5.00');

        $this->actingAs($this->seller)->post("/urgent-requests/{$request->urgentReqID}/accept")->assertSessionHas('status');

        $this->assertMessage(self::BUYER_CHAT, 'Danish accepted your urgent request (Printing). Pay RM5.00 with their DuitNow QR and upload the receipt.');
    }

    /*
    |--------------------------------------------------------------------------
    | When nothing should be sent, and when Telegram fails
    |--------------------------------------------------------------------------
    */

    public function test_a_refused_action_sends_nothing(): void
    {
        $order = $this->order('cancelled');

        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/decline")->assertSessionHas('problem');

        Http::assertNothingSent();
    }

    public function test_an_unlinked_student_is_skipped(): void
    {
        $this->seller->forceFill(['telegramChatID' => null])->save();

        $this->actingAs($this->buyer)->post("/items/{$this->item->itemID}/order", ['orderQuantity' => 2])
            ->assertSessionHas('status');

        Http::assertNothingSent();
    }

    public function test_each_event_is_sent_once_across_several_requests(): void
    {
        $this->actingAs($this->buyer)->post("/items/{$this->item->itemID}/order", ['orderQuantity' => 2]);
        $order = Order::first();
        $this->actingAs($this->seller)->post("/selling/orders/{$order->orderID}/accept");

        $this->assertSame(1, $this->messagesTo(self::SELLER_CHAT));
        $this->assertSame(1, $this->messagesTo(self::BUYER_CHAT));
    }

    public function test_telegram_being_down_does_not_stop_the_order(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->actingAs($this->buyer)->post("/items/{$this->item->itemID}/order", ['orderQuantity' => 2])
            ->assertSessionHas('status');

        $this->assertSame(1, Order::count());
    }
}
