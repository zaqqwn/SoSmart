<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PushEndpoint implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Never let a client turn the future push sender into an arbitrary HTTP client.
        // This first implementation targets Android Chrome's Google push service.
        $parts = is_string($value) ? parse_url($value) : false;
        if (! $parts || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '') !== 'fcm.googleapis.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query'])
            || isset($parts['port']) || isset($parts['fragment'])
            || ! preg_match('~^/(fcm/send|wp)/[A-Za-z0-9_:\-]+$~D', $parts['path'] ?? '')) {
            $fail('Use Chrome on Android for this phone-notification setup.');
        }
    }
}
