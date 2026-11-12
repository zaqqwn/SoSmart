<?php

namespace App\Jobs;

use App\Models\UrgentRequest;
use App\Models\PushSubscription;
use App\Services\WebPushSender;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendUrgentRequestPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        public readonly int $urgentRequestId,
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
        $urgentRequest = UrgentRequest::live()->find($this->urgentRequestId);
        $subscription = PushSubscription::where('user_id', $this->recipientId)->find($this->subscriptionId);

        // Recheck before every attempt: the seller may have opted out, been
        // suspended, lost a matching listing, or signed out meanwhile. A
        // request another seller accepted is closed, so it is no longer live.
        $skipReason = match (true) {
            ! $urgentRequest => 'request_not_live',
            ! $subscription => 'subscription_missing_or_owner_changed',
            ! $urgentRequest->targetSellers()->whereKey($this->recipientId)->exists() => 'seller_no_longer_eligible',
            $urgentRequest->secondsRemaining() < 1 => 'response_window_ended',
            default => null,
        };
        if ($skipReason !== null) {
            Log::info('UrgentRequest push skipped.', [
                'urgent_request_id' => $this->urgentRequestId, 'subscription_id' => $this->subscriptionId,
                'reason' => $skipReason,
            ]);
            return;
        }

        $result = $sender->send($subscription, $urgentRequest->secondsRemaining());
        Log::info('UrgentRequest push completed.', [
            'urgent_request_id' => $this->urgentRequestId, 'subscription_id' => $this->subscriptionId,
            'result' => $result,
        ]);
        if ($result === 'expired') {
            // Keep any concurrently replaced key material intact.
            PushSubscription::whereKey($subscription->id)
                ->where('endpoint_hash', $subscription->endpoint_hash)
                ->where('auth_token', $subscription->auth_token)->delete();
        } elseif ($result === 'rejected') {
            Log::warning('Push service rejected an urgent request alert.', [
                'urgent_request_id' => $this->urgentRequestId, 'subscription_id' => $this->subscriptionId,
            ]);
        }
    }
}
