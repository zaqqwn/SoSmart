<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * sosmart:reset-demo and the DemoMarketplace catalogue it shares with DevelopmentSeeder.
 */
class ResetDemoCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed([CategorySeeder::class, DevelopmentSeeder::class]);
    }

    public function test_the_seeded_catalogue_has_sensible_items_and_only_completed_orders(): void
    {
        $this->assertSame(18, Item::count());
        // At least 15 on the buyer's first page of Home (one item is paused).
        $this->assertSame(17, Item::available()->count());
        $this->assertTrue(Item::where('itemTitle', 'Black and White A4 Printing')->exists());
        $this->assertTrue(Item::where('itemTitle', 'Student Grab from UiTM Jasin')->exists());
        $this->assertSame(14, Order::count());
        $this->assertSame(14, Order::where('orderStatus', 'completed')->count());
        $this->assertSame(12, Review::count());

        // Only Farah's items have photos, and the files exist.
        $withPhoto = Item::whereNotNull('itemImage')->with('seller.user')->get();
        $this->assertCount(5, $withPhoto);
        foreach ($withPhoto as $item) {
            $this->assertSame('Farah Nadia', $item->seller->user->userName);
            Storage::disk('public')->assertExists($item->itemImage);
        }

        // Nobody buys their own item.
        foreach (Order::all() as $order) {
            $this->assertNotSame($order->buyerID, $order->sellerID);
        }
    }

    public function test_reset_wipes_extra_orders_and_items_and_keeps_people(): void
    {
        $users = User::count();
        // An account registered by hand, with an extra order, gets wiped clean.
        $buyer = User::where('userEmail', 'nurul@student.uitm.edu.my')->first();
        Order::fromItem(User::where('userEmail', 'arif@student.uitm.edu.my')->first()->student->buyer,
            Item::where('itemTitle', 'Student Grab from UiTM Jasin')->first(), 1, null,
            Item::where('itemTitle', 'Student Grab from UiTM Jasin')->first()->options()->first()->itemOptionID);
        $this->assertSame(15, Order::count());

        $this->artisan('sosmart:reset-demo', ['--force' => true])->assertSuccessful();

        $this->assertSame(14, Order::count(), 'back to the demo history only');
        $this->assertSame(18, Item::count());
        $this->assertSame($users, User::count(), 'people are kept');
        $this->assertSame(0, Order::where('orderStatus', '!=', 'completed')->count());
        $this->assertNotNull($buyer->fresh());
    }

    public function test_reset_asks_first_and_does_nothing_when_declined(): void
    {
        $this->artisan('sosmart:reset-demo')
            ->expectsConfirmation('  Continue?', 'no')
            ->assertSuccessful();

        $this->assertSame(14, Order::count());
    }
}
