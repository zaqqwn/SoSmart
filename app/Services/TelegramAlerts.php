<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UrgentRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The 11 Telegram alerts (19 December 2026, phase 2). Supervisor review: a
 * buyer forgets an order, or a seller misses one, without a reminder.
 *
 * Every alert is one of two kinds: "you need to act" or "your order moved".
 * Each is one plain line plus a link to the page where the student acts.
 *
 * Controllers call these only AFTER the action succeeded. The messages are
 * not sent there and then: they are queued here and sent once the response
 * has gone back to the browser (app()->terminating). So a slow Telegram never
 * slows the click, and Telegram being down never stops an order.
 * Registered as a singleton, so a page that triggers several alerts sends
 * them all in one pass, each exactly once.
 */
class TelegramAlerts
{
    /** @var array<int, array{User, string}> messages waiting for the response to finish */
    private array $pending = [];

    private bool $flushRegistered = false;

    public function __construct(private readonly Telegram $telegram) {}

    /*
    |--------------------------------------------------------------------------
    | To the seller
    |--------------------------------------------------------------------------
    */

    public function newOrder(Order $order): void
    {
        $this->toSeller($order, "New order: {$this->title($order)}{$this->quantity($order)} from {$this->buyerName($order)}. Accept or decline it on SoSmart.");
    }

    public function paymentUploaded(Order $order): void
    {
        $this->toSeller($order, "{$this->buyerName($order)} uploaded a payment receipt for {$this->title($order)}. Check it and verify the payment.");
    }

    public function orderCancelled(Order $order): void
    {
        $this->toSeller($order, "{$this->buyerName($order)} cancelled the order for {$this->title($order)}.");
    }

    public function orderCompleted(Order $order): void
    {
        $this->toSeller($order, "{$this->buyerName($order)} confirmed receiving {$this->title($order)}. The order is complete.");
    }

    /** @param array<int, int> $sellerIds the sellers the request was matched to */
    public function urgentRequestPosted(UrgentRequest $request, array $sellerIds): void
    {
        $category = $request->category?->categoryName;
        $text = "New urgent request: {$category}, RM{$request->urgentReqCompensation}. "
            .'The first seller to accept gets it. It closes in '.$this->minutesLeft($request).' minutes.';

        foreach (User::whereIn('userID', $sellerIds)->get() as $seller) {
            $this->queue($seller, $text, route('urgent-requests.available'));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | To the buyer
    |--------------------------------------------------------------------------
    */

    public function orderAccepted(Order $order): void
    {
        $this->toBuyer($order, "{$this->sellerName($order)} accepted your order for {$this->title($order)}. Pay {$order->displayTotal()} with their DuitNow QR and upload the receipt.");
    }

    public function orderDeclined(Order $order): void
    {
        $this->toBuyer($order, "{$this->sellerName($order)} declined your order for {$this->title($order)}. Nothing has been charged.");
    }

    public function paymentVerified(Order $order): void
    {
        $this->toBuyer($order, "{$this->sellerName($order)} verified your payment for {$this->title($order)}. They are working on it now.");
    }

    public function paymentRejected(Order $order): void
    {
        $this->toBuyer($order, "{$this->sellerName($order)} rejected your receipt for {$this->title($order)}. Upload a new one on SoSmart.");
    }

    public function orderDelivered(Order $order): void
    {
        $this->toBuyer($order, "{$this->sellerName($order)} marked {$this->title($order)} as delivered. Confirm you received it on SoSmart.");
    }

    public function urgentRequestAccepted(Order $order): void
    {
        $category = $order->urgentRequest?->category?->categoryName;

        $this->toBuyer($order, "{$this->sellerName($order)} accepted your urgent request ({$category}). Pay {$order->displayTotal()} with their DuitNow QR and upload the receipt.");
    }

    /*
    |--------------------------------------------------------------------------
    | Sending
    |--------------------------------------------------------------------------
    */

    private function toSeller(Order $order, string $text): void
    {
        $this->queue($order->seller->user, $text, route('selling.orders.show', $order));
    }

    private function toBuyer(Order $order, string $text): void
    {
        $this->queue($order->buyer->user, $text, route('orders.show', $order));
    }

    private function queue(?User $user, string $text, string $url): void
    {
        // Not linked (an older account, or the bot was blocked): nothing to send.
        if ($user?->telegramChatID === null) {
            return;
        }

        $this->pending[] = [$user, $text."\n".$url];

        if (! $this->flushRegistered) {
            $this->flushRegistered = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    /** Sends everything queued, then empties the queue, so nothing is sent twice. */
    public function flush(): void
    {
        $messages = $this->pending;
        $this->pending = [];

        foreach ($messages as [$user, $text]) {
            try {
                $this->telegram->send($user, $text);
            } catch (Throwable $e) {
                // The action already succeeded; a lost alert must not undo it.
                Log::warning('Telegram alert failed', ['userID' => $user->userID, 'reason' => $e->getMessage()]);
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Wording
    |--------------------------------------------------------------------------
    */

    private function title(Order $order): string
    {
        return $order->isFromItem()
            ? (string) $order->item?->itemTitle
            : 'the urgent request ('.$order->urgentRequest?->category?->categoryName.')';
    }

    private function quantity(Order $order): string
    {
        return $order->isFromItem() ? ' x'.$order->orderQuantity : '';
    }

    private function buyerName(Order $order): string
    {
        return (string) $order->buyer->user->userName;
    }

    private function sellerName(Order $order): string
    {
        return (string) $order->seller->user->userName;
    }

    private function minutesLeft(UrgentRequest $request): int
    {
        return max(1, (int) ceil(now()->diffInSeconds($request->urgentReqExpiresAt, false) / 60));
    }
}
