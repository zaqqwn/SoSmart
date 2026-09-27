<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * One sealed bid from one seller on one broadcast.
 *
 * Bidding is a single round: a seller submits one offer and the buyer picks.
 * There is no counter-offer from the buyer, because that would need a
 * messaging channel and would contradict the five-minute deadline that defines
 * the feature. Competition between bidders does the price discovery instead.
 */
class BroadcastResponse extends Model
{
    public $timestamps = false;

    /**
     * `broadcast_id` and `seller_id` come from the owning relations, and
     * `status` is driven by the accept flow below.
     *
     * `accepted_marker` is a generated column — MySQL computes it and rejects
     * any attempt to write to it, so it must never appear here.
     */
    protected $fillable = [
        'message',
        'proposed_price',
    ];

    protected function casts(): array
    {
        return [
            'proposed_price' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class, 'broadcast_id', 'id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Placing a bid
    |--------------------------------------------------------------------------
    */

    /**
     * A row here needs both foreign keys, and neither is fillable — creating
     * through $seller->broadcastResponses() would leave broadcast_id null, and
     * through $broadcast->responses() would leave seller_id null. So both are
     * set here from objects the caller already holds.
     *
     * Making seller_id fillable instead would let a request bid as somebody
     * else, which is exactly what the guard exists to prevent.
     */
    public static function place(
        Broadcast $broadcast,
        Seller $seller,
        string $proposedPrice,
        ?string $message = null
    ): self {
        if (! $broadcast->isLive()) {
            throw new RuntimeException('This request is no longer open for offers.');
        }

        // The identifier is the same value at every level of the hierarchy, so
        // this also stops a student bidding on their own request.
        if ($broadcast->buyer_id === $seller->seller_id) {
            throw new RuntimeException('You cannot bid on your own request.');
        }

        $response = new self([
            'proposed_price' => $proposedPrice,
            'message'        => $message,
        ]);

        $response->broadcast_id = $broadcast->id;
        $response->seller_id    = $seller->seller_id;
        $response->status       = 'pending';
        $response->save();

        return $response;
    }

    /*
    |--------------------------------------------------------------------------
    | State
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isDeclined(): bool
    {
        return $this->status === 'declined';
    }

    /**
     * A seller may revise their own offer while it is still pending and the
     * request is still open. This is an update to the existing row, so the
     * one-bid-per-seller rule is untouched.
     */
    public function canBeEdited(): bool
    {
        return $this->isPending() && $this->broadcast->isLive();
    }

    public function revise(string $price, ?string $message = null): void
    {
        if (! $this->canBeEdited()) {
            throw new RuntimeException('This offer can no longer be changed.');
        }

        $this->proposed_price = $price;

        // Assign even when null so a seller can remove an earlier optional
        // message while editing their one response.
        $this->message = $message;

        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Acceptance
    |--------------------------------------------------------------------------
    */

    /**
     * The buyer picks this bid.
     *
     * Four writes that must all happen or none: every other offer is declined,
     * this one is accepted, the request closes, and the order is created. A
     * failure part-way through would otherwise leave a closed broadcast with
     * no order, or two live winners.
     *
     * The order opens at `accepted` rather than `pending` — the seller offered
     * and the buyer chose, so asking the seller to accept again asks twice.
     */
    public function accept(int $quantity = 1, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($quantity, $notes) {
            // The broadcast row is the shared lock for every competing offer.
            // Two acceptance clicks for different responses therefore queue
            // behind one another instead of both seeing a pending winner.
            $broadcast = Broadcast::query()
                ->whereKey($this->broadcast_id)
                ->lockForUpdate()
                ->firstOrFail();

            $response = self::query()
                ->whereKey($this->id)
                ->where('broadcast_id', $broadcast->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($broadcast->status === 'closed' || $broadcast->order()->exists()) {
                throw new RuntimeException('An offer has already been accepted for this request.');
            }

            if (! $response->isPending()) {
                throw new RuntimeException('Only a pending offer can be accepted.');
            }

            $response->load('seller.user');
            if (! $response->seller->user->isVerified()) {
                throw new RuntimeException('This seller is no longer available for new orders.');
            }

            // Everyone else loses. A query-builder update, so it does not pass
            // through mass-assignment rules.
            $broadcast->responses()
                      ->where('id', '!=', $response->id)
                      ->where('status', 'pending')
                      ->update(['status' => 'declined']);

            $response->status = 'accepted';
            $response->save();

            $broadcast->close();

            // Use the locked broadcast instance when taking the buyer and
            // source snapshot for the order.
            $response->setRelation('broadcast', $broadcast);
            $order = Order::fromBroadcastResponse($response, $quantity, $notes);

            // Keep the caller's model in sync for notification/UI code after
            // this transaction returns.
            $this->setRawAttributes($response->getAttributes(), true);
            $this->setRelation('broadcast', $broadcast);

            return $order;
        });
    }

    public function decline(): void
    {
        $this->status = 'declined';
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    /** Cheapest first — the order a buyer most often wants to see bids in. */
    public function scopeCheapestFirst(Builder $query): Builder
    {
        return $query->orderBy('proposed_price');
    }
}
