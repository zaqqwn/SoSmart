<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Rules\PushEndpoint;
use App\Rules\PushKey;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;
use Throwable;

class WebPushSender
{
    /** Returns sent, expired, or rejected. Transient failures are retried by the queue. */
    public function send(PushSubscription $subscription, int $ttl): string
    {
        if (Validator::make($subscription->getAttributes(), [
            'endpoint' => ['required', 'string', 'max:2048', new PushEndpoint],
            'public_key' => ['required', 'string', 'max:100', new PushKey(65)],
            'auth_token' => ['required', 'string', 'max:30', new PushKey(16)],
        ])->fails()) {
            Log::warning('Web Push subscription validation failed.', ['subscription_id' => $subscription->id]);
            return 'rejected';
        }

        try {
            $sender = $this->transport();
            $report = $sender->sendOneNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => 'aes128gcm',
            ]), '{"type":"urgent-request"}', ['TTL' => max(1, min(300, $ttl)), 'urgency' => 'high']);
        } catch (Throwable $error) {
            Log::warning('Web Push transport exception.', [
                'subscription_id' => $subscription->id, 'exception_type' => $error::class,
            ]);
            // Do not chain the original exception: it may contain a secret endpoint.
            throw new RuntimeException('Web Push transport failed; retry pending.');
        }

        Log::info('Web Push service response.', [
            'subscription_id' => $subscription->id,
            'http_status' => $report->getResponse()?->getStatusCode(),
            'accepted' => $report->isSuccess(),
            'expired' => $report->isSubscriptionExpired(),
        ]);

        if ($report->isSuccess()) {
            return 'sent';
        }
        if ($report->isSubscriptionExpired()) {
            return 'expired';
        }
        $status = $report->getResponse()?->getStatusCode();
        if ($status === null || $status === 429 || $status >= 500) {
            throw new RuntimeException('Web Push service temporarily unavailable; retry pending.');
        }

        return 'rejected';
    }

    protected function transport(): WebPush
    {
        return new WebPush(
            auth: ['VAPID' => config('webpush.vapid')],
            client: new Client(['timeout' => 15, 'connect_timeout' => 5, 'allow_redirects' => false]),
        );
    }
}
