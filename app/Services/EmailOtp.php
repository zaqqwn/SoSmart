<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * One-time codes for the email check inside UC01 Register Account.
 *
 * Codes live in Laravel's cache layer with a time-to-live, not in a table of
 * their own. A cache entry expires by itself, so there is no housekeeping job
 * and no drawer of stale codes accumulating in the database. Its physical
 * backing store happens to be the `cache` table, which is a configuration
 * detail rather than part of the data model.
 *
 * The code is stored HASHED. The cache is readable by anything with database
 * access, and a plaintext code sitting there would let a reader verify
 * somebody else's address.
 */
class EmailOtp
{
    public const LENGTH = 6;

    public const TTL_MINUTES = 10;

    /** Wrong guesses allowed before the code is destroyed. */
    public const MAX_ATTEMPTS = 5;

    /**
     * Issue a fresh code, replacing any previous one for this address.
     */
    public function issue(string $email): string
    {
        // random_int is cryptographically secure; rand() and mt_rand() are not
        // and would make codes predictable.
        $code = str_pad((string) random_int(0, 999999), self::LENGTH, '0', STR_PAD_LEFT);

        Cache::put($this->codeKey($email), Hash::make($code), now()->addMinutes(self::TTL_MINUTES));
        Cache::forget($this->attemptsKey($email));

        return $code;
    }

    /**
     * Check a submitted code. A correct code is consumed immediately so it
     * cannot be replayed.
     */
    public function check(string $email, string $code): bool
    {
        $hash = Cache::get($this->codeKey($email));

        if ($hash === null) {
            return false;
        }

        if (! Hash::check($code, $hash)) {
            $this->recordFailure($email);

            return false;
        }

        $this->clear($email);

        return true;
    }

    public function hasActiveCode(string $email): bool
    {
        return Cache::has($this->codeKey($email));
    }

    public function attemptsRemaining(string $email): int
    {
        return max(0, self::MAX_ATTEMPTS - (int) Cache::get($this->attemptsKey($email), 0));
    }

    public function clear(string $email): void
    {
        Cache::forget($this->codeKey($email));
        Cache::forget($this->attemptsKey($email));
    }

    /**
     * Too many wrong guesses destroys the code, so a six-digit space cannot be
     * walked through by brute force. The user requests a new one.
     */
    private function recordFailure(string $email): void
    {
        $attempts = (int) Cache::get($this->attemptsKey($email), 0) + 1;

        Cache::put($this->attemptsKey($email), $attempts, now()->addMinutes(self::TTL_MINUTES));

        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::forget($this->codeKey($email));
        }
    }

    private function codeKey(string $email): string
    {
        return 'otp:'.strtolower($email);
    }

    private function attemptsKey(string $email): string
    {
        return 'otp-attempts:'.strtolower($email);
    }
}
