<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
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
    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        foreach (['Seller', 'Buyer'] as $index => $name) {
            $user = User::create(['name' => $name, 'email' => strtolower($name).'@student.uitm.edu.my', 'password' => 'password123']);
            $user->account_status = 'verified';
            $user->email_verified_at = now();
            $user->save();
            $user->student()->create(['matric_no' => '202100000'.($index + 1)])->buyer()->create([]);
            if ($index === 0) {
                $this->sellerUser = $user->refresh();
            } else {
                $this->buyerUser = $user->refresh();
            }
        }
        Storage::disk('public')->put('qr/original.png', 'original QR');
        Storage::disk('public')->put('listings/original.png', 'original photo');
        $seller = $this->sellerUser->student->seller()->create(['qr_code_path' => 'qr/original.png']);
        $category = Category::create(['name' => 'Goods', 'slug' => 'goods', 'icon' => 'box', 'type' => 'product']);
        $this->listing = $seller->listings()->create([
            'category_id' => $category->id, 'title' => "Student's calculator", 'description' => 'Works well',
            'price' => '25.00', 'image_path' => 'listings/original.png',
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
        foreach (['/orders/not-a-number', '/orders/not-a-number/pay', '/selling/orders/not-a-number', '/selling/not-a-number/edit', '/listings/1abc'] as $url) {
            $this->actingAs($this->buyerUser)->get($url)->assertNotFound();
        }
    }

    public function test_suspended_sellers_cannot_receive_new_orders(): void
    {
        $this->sellerUser->account_status = 'suspended';
        $this->sellerUser->save();
        $this->actingAs($this->buyerUser)->get('/browse')->assertOk()->assertDontSee(e($this->listing->title), false);
        $this->get('/listings/'.$this->listing->id)->assertOk()->assertDontSee('Place an order');
        $this->post('/listings/'.$this->listing->id.'/order', ['quantity' => 1])->assertSessionHas('problem');
        $this->assertSame(0, Order::count());
    }

    public function test_a_listing_title_is_not_inserted_into_javascript(): void
    {
        // Delete now uses the themed <dialog> on the edit page, so there is no
        // inline script at all; the title only appears as Blade-escaped text in
        // the dialog heading.
        $this->listing->update(['title' => "Student's calculator');alert(1);//"]);
        $this->actingAs($this->sellerUser)->get('/selling/'.$this->listing->id.'/edit')->assertOk()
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
            $this->assertSame('qr/original.png', $this->sellerUser->student->seller->fresh()->qr_code_path);
        }
    }

    public function test_a_failed_listing_photo_replacement_keeps_the_original_file(): void
    {
        Event::listen('eloquent.updating: '.Listing::class, function () {
            throw new RuntimeException('Simulated database failure');
        });
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($this->sellerUser)->post('/selling/'.$this->listing->id, [
                'title' => 'Updated calculator', 'description' => 'Works well', 'category_id' => $this->listing->category_id,
                'price' => '25', 'image' => UploadedFile::fake()->image('new.png'),
            ]);
            $this->fail('The simulated failure should have been thrown.');
        } catch (RuntimeException $e) {
            Storage::disk('public')->assertExists('listings/original.png');
            $this->assertCount(1, Storage::disk('public')->files('listings'));
            $this->assertSame('listings/original.png', $this->listing->fresh()->image_path);
        }
    }

    public function test_a_failed_receipt_replacement_keeps_the_old_evidence(): void
    {
        $order = Order::fromListing($this->buyerUser->student->buyer, $this->listing);
        $order->accept();
        Storage::disk('local')->put('receipts/original.png', 'original receipt');
        $payment = $order->payment()->create(['receipt_path' => 'receipts/original.png']);
        $payment->status = 'rejected';
        $payment->save();
        Event::listen('eloquent.updating: '.Payment::class, function () {
            throw new RuntimeException('Simulated database failure');
        });
        $this->actingAs($this->buyerUser)->post('/orders/'.$order->id.'/pay', [
            'receipt' => UploadedFile::fake()->image('new.png'),
        ])->assertSessionHas('problem');
        Storage::disk('local')->assertExists('receipts/original.png');
        $this->assertCount(1, Storage::disk('local')->files('receipts'));
        $this->assertSame('receipts/original.png', $payment->refresh()->receipt_path);
        $this->assertSame('rejected', $payment->status);
    }
}
