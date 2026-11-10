<?php

namespace App\Services;

use App\Jobs\SendBroadcastPush;
use App\Models\Broadcast;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Throwable;

class BroadcastPush
{
    public function queue(Broadcast $broadcast, array $recipientIds): void
    {
        if (! config('webpush.vapid.publicKey') || ! config('webpush.vapid.privateKey')
            || ! config('webpush.vapid.subject')) {
            return;
        }

        try {
            PushSubscription::whereIn('user_id', $recipientIds)->select(['id', 'user_id'])
                ->chunkById(100, function ($subscriptions) use ($broadcast) {
                    foreach ($subscriptions as $subscription) {
                        Bus::dispatch(new SendBroadcastPush($broadcast->id, $subscription->id, $subscription->user_id));
                    }
                });
        } catch (Throwable) {
            // The broadcast has already been committed and matching sellers
            // still see it under Available work; only the phone alert is lost.
            // Never put endpoints or key-bearing exception messages in the log.
            Log::warning('Broadcast push could not be queued; the broadcast was kept.', ['broadcast_id' => $broadcast->id]);
        }
    }
}
