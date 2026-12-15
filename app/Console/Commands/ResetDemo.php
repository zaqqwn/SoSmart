<?php

namespace App\Console\Commands;

use Database\Seeders\DemoMarketplace;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Wipes the marketplace (items, orders, payments, reviews, urgent requests) and
 * refills it with the demo catalogue from DemoMarketplace, so every account starts
 * clean before a presentation. People, categories and sellers' DuitNow QR codes
 * are kept. Local environment only, and it asks first unless --force is given.
 *
 *   php artisan sosmart:reset-demo
 */
class ResetDemo extends Command
{
    protected $signature = 'sosmart:reset-demo {--force : Do not ask for confirmation}';

    protected $description = 'Delete all items, orders, payments, reviews and urgent requests, then reseed the demo catalogue (local only)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('  Refused: this command only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        $counts = collect(['items', 'item_options', 'orders', 'payments', 'reviews', 'urgent_requests'])
            ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]);
        $this->line('');
        $this->line('  This permanently deletes: '.$counts->map(fn ($n, $t) => "{$n} {$t}")->implode(', ').',');
        $this->line('  plus every item photo and payment receipt file. Users, categories and QR codes are kept.');
        if (! $this->option('force') && ! $this->confirm('  Continue?')) {
            $this->line('  Cancelled. Nothing was changed.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            // Children before parents: orders hold back urgent requests and items.
            DB::table('reviews')->delete();
            DB::table('payments')->delete();
            DB::table('orders')->delete();
            DB::table('urgent_requests')->delete();
            DB::table('item_options')->delete();
            DB::table('items')->delete();
        });
        Storage::disk('public')->delete(Storage::disk('public')->files('items'));
        Storage::disk('local')->delete(Storage::disk('local')->files('receipts'));

        $result = DemoMarketplace::seed();

        $this->info("  Done: {$result['items']} items and {$result['orders']} completed orders seeded.");
        $this->line('  Accounts you registered yourself have no orders, so they start clean.');
        $this->line('');

        return self::SUCCESS;
    }
}
