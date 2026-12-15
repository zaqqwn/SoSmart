<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SystemRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $sellerUser;
    private User $buyerUser;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        foreach (['Seller', 'Buyer'] as $index => $name) {
            $user = User::create(['userName' => $name, 'userEmail' => strtolower($name).'@student.uitm.edu.my', 'userPass' => 'password123']);
            $user->accountStatus = 'verified';
            $user->userVerifiedAt = now();
            $user->save();
            $user->student()->create(['matricNo' => '202100000'.($index + 1)])->buyer()->create([]);
            if ($index === 0) {
                $this->sellerUser = $user->refresh();
            } else {
                $this->buyerUser = $user->refresh();
            }
        }
        Storage::disk('public')->put('qr/original.png', 'original QR');
        Storage::disk('public')->put('items/original.png', 'original photo');
        $seller = $this->sellerUser->student->seller()->create(['qrCodePath' => 'qr/original.png']);
        $category = Category::create(['categoryName' => 'Goods', 'categorySlug' => 'goods', 'categoryIcon' => 'box', 'categoryType' => 'product']);
        $this->item = $seller->items()->create([
            'categoryID' => $category->categoryID, 'itemTitle' => "Student's calculator", 'itemDesc' => 'Works well',
            'itemPrice' => '25.00', 'itemImage' => 'items/original.png',
        ])->refresh();
    }

    public function test_malformed_search_and_filter_parameters_do_not_crash_pages(): void
    {
        foreach (['/browse?q[]=x&category[]=x', '/orders?filter[]=x', '/selling/orders?filter[]=x', '/selling/orders?filter=unknown'] as $url) {
            $this->actingAs($this->sellerUser)->get($url)->assertOk();
        }
    }

    public function test_non_numeric_identifiers_return_not_found(): void
    {
        foreach (['/orders/not-a-number', '/orders/not-a-number/pay', '/selling/orders/not-a-number', '/selling/not-a-number/edit', '/items/1abc'] as $url) {
            $this->actingAs($this->buyerUser)->get($url)->assertNotFound();
        }
    }

    public function test_suspended_sellers_cannot_receive_new_orders(): void
    {
        $this->sellerUser->accountStatus = 'suspended';
        $this->sellerUser->save();
        $this->actingAs($this->buyerUser)->get('/browse')->assertOk()->assertDontSee(e($this->item->itemTitle), false);
        $this->get('/items/'.$this->item->itemID)->assertOk()->assertDontSee('Place an order');
        $this->post('/items/'.$this->item->itemID.'/order', ['orderQuantity' => 1])->assertSessionHas('problem');
        $this->assertSame(0, Order::count());
    }

    public function test_a_item_title_is_not_inserted_into_javascript(): void
    {
        // Delete now uses the themed <dialog> on the edit page, so there is no
        // inline script at all; the title only appears as Blade-escaped text in
        // the dialog heading.
        $this->item->update(['itemTitle' => "Student's calculator');alert(1);//"]);
        $this->actingAs($this->sellerUser)->get('/selling/'.$this->item->itemID.'/edit')->assertOk()
            ->assertDontSee('confirm(', false)
            ->assertDontSee("calculator');alert(1)", false)
            ->assertSee(e("Delete Student's calculator');alert(1);//?"), false);
    }

    public function test_a_failed_qr_replacement_keeps_the_original_file(): void
    {
        Event::listen('eloquent.updating: '.Seller::class, function () {
            throw new RuntimeException('Simulated database failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->sellerUser)->post('/profile/qr', ['qr_code' => UploadedFile::fake()->image('new.png')]);
            $this->fail('The simulated failure should have been thrown.');
        } catch (RuntimeException $e) {
            Storage::disk('public')->assertExists('qr/original.png');
            $this->assertCount(1, Storage::disk('public')->files('qr'));
            $this->assertSame('qr/original.png', $this->sellerUser->student->seller->fresh()->qrCodePath);
        }
    }

    public function test_a_failed_item_photo_replacement_keeps_the_original_file(): void
    {
        Event::listen('eloquent.updating: '.Item::class, function () {
            throw new RuntimeException('Simulated database failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->sellerUser)->post('/selling/'.$this->item->itemID, [
                'itemTitle' => 'Updated calculator', 'itemDesc' => 'Works well', 'categoryID' => $this->item->categoryID,
                'itemPrice' => '25', 'image' => UploadedFile::fake()->image('new.png'),
            ]);
            $this->fail('The simulated failure should have been thrown.');
        } catch (RuntimeException $e) {
            Storage::disk('public')->assertExists('items/original.png');
            $this->assertCount(1, Storage::disk('public')->files('items'));
            $this->assertSame('items/original.png', $this->item->fresh()->itemImage);
        }
    }

    public function test_a_failed_receipt_replacement_keeps_the_old_evidence(): void
    {
        $order = Order::fromItem($this->buyerUser->student->buyer, $this->item);
        $order->accept();
        Storage::disk('local')->put('receipts/original.png', 'original receipt');
        $payment = $order->payment()->create(['receiptPath' => 'receipts/original.png']);
        $payment->paymentStatus = 'rejected';
        $payment->save();
        Event::listen('eloquent.updating: '.Payment::class, function () {
            throw new RuntimeException('Simulated database failure');
        });
        $this->actingAs($this->buyerUser)->post('/orders/'.$order->orderID.'/pay', [
            'receipt' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHas('problem');
        Storage::disk('local')->assertExists('receipts/original.png');
        $this->assertCount(1, Storage::disk('local')->files('receipts'));
        $this->assertSame('receipts/original.png', $payment->refresh()->receiptPath);
        $this->assertSame('rejected', $payment->paymentStatus);
    }
}
