<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UC13 Make Payment and UC08 View Receipt.
 */
class MakePaymentTest extends TestCase
{
    use RefreshDatabase;

    private Category $printing;

    private User $danish;   // seller, has a QR

    private User $arif;     // buyer

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $this->printing = Category::create([
            'categoryName' => 'Printing', 'categorySlug' => 'printing', 'categoryIcon' => 'print', 'categoryType' => 'service',
        ]);

        $this->danish = $this->seller();
        $this->arif   = $this->student('Arif Iskandar', 'arif@student.uitm.edu.my', '2022998877');
    }

    /*
    |--------------------------------------------------------------------------
    | Fixtures
    |--------------------------------------------------------------------------
    */

    private function student(string $name, string $email, string $matric): User
    {
        $user = User::create(['userName' => $name, 'userEmail' => $email, 'userPass' => 'secret1234']);
        $user->accountStatus    = 'verified';
        $user->userVerifiedAt = now();
        $user->save();

        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->refresh();
    }

    private function seller(string $name = 'Danish Haikal', string $email = 'danish@student.uitm.edu.my', string $matric = '2021334455', ?string $qr = 'qr/danish.png'): User
    {
        $user = $this->student($name, $email, $matric);
        $user->student->seller()->create(['qrCodePath' => $qr]);

        return $user->refresh();
    }

    private function item(?User $seller = null): Item
    {
        $seller ??= $this->danish;

        return $seller->student->seller->items()->create([
            'categoryID' => $this->printing->categoryID,
            'itemTitle'       => 'Cheap Printing',
            'itemDesc' => 'Black and white A4.',
            'itemPrice'       => '0.10',
            'itemPriceUnit'  => 'per page',
        ]);
    }

    private function order(string $status = 'accepted', ?User $seller = null, ?User $buyer = null): Order
    {
        $buyer ??= $this->arif;

        $order = Order::fromItem($buyer->student->buyer, $this->item($seller), 35);

        if ($status !== 'pending') {
            $order->orderStatus = $status;
            $order->save();
        }

        return $order->refresh();
    }

    private function receipt(): UploadedFile
    {
        return UploadedFile::fake()->image('transfer.png', 800, 1200);
    }

    /*
    |--------------------------------------------------------------------------
    | When payment is possible
    |--------------------------------------------------------------------------
    */

    public function test_the_pay_page_shows_the_qr_and_the_amount(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->get("/orders/{$order->orderID}/pay")
            ->assertOk()
            ->assertSee('Pay Danish Haikal')
            // 0.10 x 35, worked out with bcmul on the order.
            ->assertSee('RM3.50')
            ->assertSee('qr/danish.png');
    }

    public function test_a_pending_order_cannot_be_paid_yet(): void
    {
        $order = $this->order('pending');

        $this->actingAs($this->arif)
            ->get("/orders/{$order->orderID}/pay")
            ->assertRedirect("/orders/{$order->orderID}")
            ->assertSessionHas('problem');
    }

    public function test_a_cancelled_order_cannot_be_paid(): void
    {
        $order = $this->order('cancelled');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertSessionHas('problem');

        $this->assertSame(0, Payment::count());
    }

    public function test_an_order_already_in_progress_cannot_be_paid_again(): void
    {
        $order = $this->order('in_progress');

        $this->actingAs($this->arif)
            ->get("/orders/{$order->orderID}/pay")
            ->assertRedirect("/orders/{$order->orderID}")
            ->assertSessionHas('problem');
    }

    public function test_a_seller_with_no_qr_cannot_be_paid(): void
    {
        $mei   = $this->seller('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233', qr: null);
        $order = $this->order('accepted', $mei);

        $this->actingAs($this->arif)
            ->get("/orders/{$order->orderID}/pay")
            ->assertRedirect("/orders/{$order->orderID}")
            ->assertSessionHas('problem');
    }

    /*
    |--------------------------------------------------------------------------
    | Uploading
    |--------------------------------------------------------------------------
    */

    public function test_uploading_a_receipt_creates_a_pending_payment(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertRedirect("/orders/{$order->orderID}")
            ->assertSessionHas('status');

        $payment = Payment::firstOrFail();

        $this->assertSame($order->orderID, (int) $payment->orderID);
        $this->assertTrue($payment->isPending());
        $this->assertNull($payment->paymentVerifiedAt);
        $this->assertStringStartsWith('receipts/', $payment->receiptPath);

        // The order does not advance yet — only the seller verifying it does.
        $this->assertSame('accepted', $order->refresh()->orderStatus);
    }

    /**
     * A receipt is evidence of a real bank transfer, so it must not be
     * reachable by url. It goes on the private disk, never the public one.
     */
    public function test_a_receipt_is_stored_privately_not_publicly(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()]);

        $path = Payment::firstOrFail()->receiptPath;

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_the_upload_must_be_an_image(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", [
                'receipt' => UploadedFile::fake()->create('statement.pdf', 40, 'application/pdf'),
            ])
            ->assertSessionHasErrors('receipt');

        $this->assertSame(0, Payment::count());
    }

    public function test_a_receipt_is_required(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", [])
            ->assertSessionHasErrors('receipt');
    }

    /*
    |--------------------------------------------------------------------------
    | One payment per order
    |--------------------------------------------------------------------------
    */

    public function test_a_receipt_cannot_be_replaced_while_the_seller_is_checking_it(): void
    {
        $order   = $this->order('accepted');
        $payment = $order->payment()->create(['receiptPath' => 'receipts/first.png']);

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertSessionHas('problem');

        $this->assertSame('receipts/first.png', $payment->refresh()->receiptPath);
        $this->assertSame(1, Payment::count());
    }

    public function test_a_verified_payment_cannot_be_replaced(): void
    {
        $order   = $this->order('accepted');
        $payment = $order->payment()->create(['receiptPath' => 'receipts/first.png']);
        $payment->verify();

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertSessionHas('problem');

        $this->assertSame('receipts/first.png', $payment->refresh()->receiptPath);
    }

    /**
     * payments.orderID is UNIQUE, so a rejected receipt is overwritten rather
     * than a second row being created.
     */
    public function test_a_rejected_receipt_can_be_uploaded_again(): void
    {
        $order = $this->order('accepted');

        Storage::disk('local')->put('receipts/first.png', 'old');
        $payment = $order->payment()->create(['receiptPath' => 'receipts/first.png']);
        $payment->reject();

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertSessionHas('status');

        $payment->refresh();

        $this->assertSame(1, Payment::count());
        $this->assertTrue($payment->isPending());
        $this->assertNotSame('receipts/first.png', $payment->receiptPath);

        // The superseded evidence does not linger on disk.
        Storage::disk('local')->assertMissing('receipts/first.png');
        Storage::disk('local')->assertExists($payment->receiptPath);
    }

    /*
    |--------------------------------------------------------------------------
    | Who may see a receipt
    |--------------------------------------------------------------------------
    */

    public function test_the_buyer_and_the_seller_can_both_view_the_receipt(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()]);

        $this->actingAs($this->arif)->get("/orders/{$order->orderID}/receipt")->assertOk();
        $this->actingAs($this->danish)->get("/orders/{$order->orderID}/receipt")->assertOk();
    }

    public function test_a_student_not_on_the_order_cannot_view_the_receipt(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()]);

        $stranger = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');

        $this->actingAs($stranger)
            ->get("/orders/{$order->orderID}/receipt")
            ->assertNotFound();
    }

    public function test_a_buyer_cannot_pay_someone_elses_order(): void
    {
        $mei   = $this->student('Mei Ling', 'meiling@student.uitm.edu.my', '2022112233');
        $order = $this->order('accepted', null, $mei);

        $this->actingAs($this->arif)->get("/orders/{$order->orderID}/pay")->assertNotFound();
        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()])
            ->assertNotFound();

        $this->assertSame(0, Payment::count());
    }

    public function test_a_visitor_who_is_not_logged_in_cannot_pay(): void
    {
        $order = $this->order('accepted');

        $this->get("/orders/{$order->orderID}/pay")->assertRedirect('/login');
        $this->get("/orders/{$order->orderID}/receipt")->assertRedirect('/login');
    }

    /*
    |--------------------------------------------------------------------------
    | The seller's view of it
    |--------------------------------------------------------------------------
    */

    public function test_the_seller_sees_that_a_receipt_is_waiting(): void
    {
        $order = $this->order('accepted');

        $this->actingAs($this->arif)
            ->post("/orders/{$order->orderID}/pay", ['receipt' => $this->receipt()]);

        $this->actingAs($this->danish)
            ->get("/selling/orders/{$order->orderID}")
            ->assertOk()
            ->assertSee('Waiting to be checked')
            ->assertSee('View the receipt');
    }
}
