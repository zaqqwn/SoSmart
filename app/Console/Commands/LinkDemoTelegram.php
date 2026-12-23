<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Demo helper (19 December 2026). Telegram must be linked before a student can
 * use the marketplace, so before a presentation every seeded student is linked
 * to the presenter's own Telegram. All their notifications then arrive on one
 * phone.
 *
 *   php artisan sosmart:link-demo-telegram --from=2021456789   copy from a linked student
 *   php artisan sosmart:link-demo-telegram 123456789           use this chat id
 *
 * Link one account through the Connect Telegram page first; --from copies its
 * chat id. Refused outside the local environment.
 */
class LinkDemoTelegram extends Command
{
    protected $signature = 'sosmart:link-demo-telegram
        {chatID? : The Telegram chat id to link every student to}
        {--from= : Copy the chat id of this already-linked student (matric number)}';

    protected $description = 'Link every student account to one Telegram chat for a demo (local only)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('  Refused: this command only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        $chatId = $this->argument('chatID');

        if ($from = $this->option('from')) {
            $chatId = Student::where('matricNo', $from)->first()?->user?->telegramChatID;

            if ($chatId === null) {
                $this->error("  {$from} has not linked Telegram yet. Link it on the Connect Telegram page first.");

                return self::FAILURE;
            }
        }

        if (! is_string($chatId) || preg_match('/^-?\d{1,20}$/', $chatId) !== 1) {
            $this->error('  Give a numeric chat id, or --from=<matric> of a linked student.');

            return self::FAILURE;
        }

        $count = User::whereHas('student')->update(['telegramChatID' => $chatId]);

        $this->info("  Linked {$count} student accounts to Telegram chat {$chatId}.");

        return self::SUCCESS;
    }
}
