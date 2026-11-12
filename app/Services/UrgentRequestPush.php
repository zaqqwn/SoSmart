<?php

namespace App\Services;

use App\Jobs\SendUrgentRequestPush;
use App\Models\UrgentRequest;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Throwable;

class UrgentRequestPush
{
    public function queue(UrgentRequest $urgentRequest, array $recipientIds): void
    {
        if (! config('webpush.vapid.publicKey') || ! config('webpush.vapid.privateKey')
            || ! config('webpush.vapid.subject')) {
            return;
        }

        try {
            PushSubscription::whereIn('user_id', $recipientIds)->select(['id', 'user_id'])
                ->chunkById(100, function ($subscriptions) use ($urgentRequest) {
                    foreach ($subscriptions as $subscription) {
                        Bus::dispatch(new SendUrgentRequestPush($urgentRequest->id, $subscription->id, $subscription->user_id));
                    }
                });
        } catch (Throwable) {
            // The urgent request has already been committed and matching sellers
            // still see it under Available work; only the phone alert is lost.
            // Never put endpoints or key-bearing exception messages in the log.
            Log::warning('UrgentRequest push could not be queued; the urgent request was kept.', ['urgent_request_id' => $urgentRequest->id]);
        }
    }
}
