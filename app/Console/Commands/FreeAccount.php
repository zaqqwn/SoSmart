<?php

namespace App\Console\Commands;

use App\Models\Student;
use App\Models\User;
use App\Services\EmailOtp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Development helper for rehearsing UC01 Register Account and UC02 Verify Account
 * with a real student email. Registration needs the email and the matric number
 * to be unused, so this "parks" the existing account instead of deleting it:
 * its email and matric number are renamed, and every order, payment, review and
 * urgent request stays attached to it, so other sellers keep their ratings.
 *
 *   php artisan sosmart:free-account 2025140555
 *
 * The parked account can still be found in Admin > Users under its new email.
 * It is refused outside the local environment.
 */
class FreeAccount extends Command
{
    protected $signature = 'sosmart:free-account {matric : The 10-digit matric number to free}';

    protected $description = 'Park a student account so its email and matric number can be registered again (local only)';

    public function handle(EmailOtp $otp): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('  Refused: this command only runs when APP_ENV=local.');

            return self::FAILURE;
        }

        $matric = $this->argument('matric');
        if (! preg_match('/^\d{10}$/', $matric)) {
            $this->error('  The matric number must be 10 digits.');

            return self::FAILURE;
        }

        $email = $matric.'@student.uitm.edu.my';
        $student = Student::where('matricNo', $matric)->first();
        $user = $student?->user ?? User::where('userEmail', $email)->first();

        if (! $user) {
            $this->info("  Nothing to do: {$email} and matric {$matric} are already free.");

            return self::SUCCESS;
        }

        // The first unused number n gives parkedN-<matric>@... and PN-<matric> (fits matricNo's 15 characters).
        $n = 1;
        while (User::where('userEmail', "parked{$n}-{$email}")->exists()
            || Student::where('matricNo', "P{$n}-{$matric}")->exists()) {
            $n++;
        }
        $newEmail = "parked{$n}-{$email}";
        $newMatric = "P{$n}-{$matric}";

        DB::transaction(function () use ($user, $newEmail, $newMatric) {
            $user->forceFill(['userEmail' => $newEmail])->save();
            $user->student?->forceFill(['matricNo' => $newMatric])->save();
            // Sign the parked account out everywhere.
            DB::table('sessions')->where('user_id', $user->getKey())->delete();
        });
        $otp->clear($email);

        $this->line('');
        $this->line("  Parked user #{$user->getKey()} ({$user->userName}):");
        $this->line("    email  {$email}  ->  {$newEmail}");
        $this->line("    matric {$matric}  ->  {$newMatric}");
        $this->line('    Orders, payments, reviews and urgent requests stay with the parked account.');
        $this->info("  {$email} and {$matric} can now be registered again at /register.");
        $this->line('');

        return self::SUCCESS;
    }
}
