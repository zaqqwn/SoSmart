<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one plain message so SMTP settings can be checked without going
 * through registration. Failures here are configuration problems, not
 * application bugs, and this separates the two.
 *
 *   php artisan sosmart:mail-test you@gmail.com
 */
class MailTest extends Command
{
    protected $signature = 'sosmart:mail-test {to : Address to send the test message to}';

    protected $description = 'Send a test email to confirm the mail configuration works';

    public function handle(): int
    {
        $to = $this->argument('to');

        $this->line('');
        $this->line('  mailer : '.config('mail.default'));
        $this->line('  host   : '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
        $this->line('  scheme : '.(config('mail.mailers.smtp.scheme') ?: 'auto'));
        $this->line('  user   : '.(config('mail.mailers.smtp.username') ?: '(blank)'));
        $this->line('  from   : '.(config('mail.from.address') ?: '(blank)'));
        $this->line('  to     : '.$to);
        $this->line('');

        foreach (['mail.mailers.smtp.username', 'mail.mailers.smtp.password', 'mail.from.address'] as $key) {
            if (blank(config($key))) {
                $this->error('  '.$key.' is empty. Fill it in .env, then run: php artisan config:clear');

                return self::FAILURE;
            }
        }

        try {
            Mail::raw(
                "This is a test message from the Student Marketplace with Urgent Request System.\n\n"
                ."If you are reading it, SMTP is configured correctly and OTP codes will arrive by email.",
                fn ($message) => $message->to($to)->subject('SoSmart mail configuration test')
            );
        } catch (Throwable $e) {
            $this->error('  Sending failed: '.$e->getMessage());
            $this->line('');
            $this->line('  Common causes:');
            $this->line('    - Using your normal Google password instead of a 16-character App Password');
            $this->line('    - 2-Step Verification not enabled on the Google account');
            $this->line('    - Port 587 blocked by a firewall or the campus network');
            $this->line('    - Stale config cache: run php artisan config:clear');
            $this->line('');

            return self::FAILURE;
        }

        $this->info('  Sent. Check the inbox (and the spam folder).');
        $this->line('');

        return self::SUCCESS;
    }
}
