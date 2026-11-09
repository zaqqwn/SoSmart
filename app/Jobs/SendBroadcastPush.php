<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\PushSubscription;
use App\Services\WebPushSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendBroadcastPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public readonly int $broadcastId,
        public readonly int $subscriptionId,
        public readonly int $recipientId,
    ) {
        $this->onConnection('database')->onQueue('webpush')->afterCommit();
    }

    public function backoff(): array
    {
        return [10, 30];
    }

    public function handle(WebPushSender $sender): void
    {
        $broadcast = Broadcast::live()->find($this->broadcastId);
        $subscription = PushSubscription::where('user_id', $this->recipientId)->find($this->subscriptionId);

        // Recheck before every attempt: the seller may have opted out, been
        // suspended, lost a matching listing, responded, or signed out meanwhile.
        $skipReason = match (true) {
            ! $broadcast => 'request_not_live',
            ! $subscription => 'subscription_missing_or_owner_changed',
            ! $broadcast->targetSellers()->whereKey($this->recipientId)->exists() => 'seller_no_longer_eligible',
            $broadcast->responses()->where('seller_id', $this->recipientId)->exists() => 'seller_already_responded',
            $broadcast->secondsRemaining() < 1 => 'response_window_ended',
            default => null,
        };
        if ($skipReason !== null) {
            Log::info('Broadcast push skipped.', [
                'broadcast_id' => $this->broadcastId, 'subscription_id' => $this->subscriptionId,
                'reason' => $skipReason,
            ]);
            return;
        }

        $result = $sender->send($subscription, $broadcast->secondsRemaining());
        Log::info('Broadcast push completed.', [
            'broadcast_id' => $this->broadcastId, 'subscription_id' => $this->subscriptionId,
            'result' => $result,
        ]);
        if ($result === 'expired') {
            // Keep any concurrently replaced key material intact.
            PushSubscription::whereKey($subscription->id)
                ->where('endpoint_hash', $subscription->endpoint_hash)
                ->where('auth_token', $subscription->auth_token)->delete();
        } elseif ($result === 'rejected') {
            Log::warning('Push service rejected a broadcast alert.', [
                'broadcast_id' => $this->broadcastId, 'subscription_id' => $this->subscriptionId,
            ]);
        }
    }
}
