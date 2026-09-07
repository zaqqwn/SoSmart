<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use RuntimeException;

/**
 * Where both order paths converge. An order comes from either a listing or a
 * broadcast — never both, never neither — and from that point on the two are
 * indistinguishable, so payment and review logic is written once.
 */
class Order extends Model
{
    public $timestamps = false;

    /**
     * The buyer chooses only these two. Everything else — both parties, the
     * source, the price, the status — is set by application logic.
     *
     * `agreed_price` is especially deliberate: it is copied from the listing
     * or the winning bid, never accepted from a request, or a buyer could
     * name their own price.
     */
    protected $fillable = [
        'quantity',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
            'order_date'   => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * How long a delivered order waits for the buyer to confirm before the
     * scheduled job completes it on their behalf.
     */
    public const AUTO_COMPLETE_AFTER_MINUTES = 60;

    /**
     * The only moves the lifecycle permits. The database constrains the set of
     * valid values; this constrains the order they may be reached in, which a
     * CHECK constraint cannot express because it cannot see the previous value.
     */
    private const TRANSITIONS = [
        'pending'     => ['accepted', 'cancelled'],
        'accepted'    => ['in_progress', 'cancelled'],
        'in_progress' => ['delivered'],
        'delivered'   => ['completed'],
        'completed'   => [],
        'cancelled'   => [],
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class, 'buyer_id', 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }

    /** Null on a broadcast-derived order. */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id', 'id');
    }

    /** Null on a listing-derived order. */
    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class, 'broadcast_id', 'id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id', 'id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'order_id', 'id');
    }

    /*
    |--------------------------------------------------------------------------
    | Creation — the two paths
    |--------------------------------------------------------------------------
    | These exist so the price snapshot and the seller can never be taken from
    | request input. Both are read from the source record.
    */

    public static function fromListing(Buyer $buyer, Listing $listing, int $quantity = 1, ?string $notes = null): self
    {
        $order = new self(['quantity' => $quantity, 'notes' => $notes]);

        $order->buyer_id     = $buyer->buyer_id;
        $order->seller_id    = $listing->seller_id;      // taken from the listing itself
        $order->listing_id   = $listing->id;
        $order->agreed_price = $listing->price;          // snapshot, not a live read
        $order->status       = 'pending';
        $order->save();

        // order_date is a database default, so it is absent until reloaded.
        return $order->refresh();
    }

    /**
     * Opens at `accepted`, not `pending`: the seller made the offer and the
     * buyer chose it, so both parties have already agreed. Asking the seller
     * to accept again would be asking twice.
     */
    public static function fromBroadcastResponse(BroadcastResponse $response, int $quantity = 1, ?string $notes = null): self
    {
        $broadcast = $response->broadcast;

        $order = new self(['quantity' => $quantity, 'notes' => $notes]);

        $order->buyer_id     = $broadcast->buyer_id;
        $order->seller_id    = $response->seller_id;
        $order->broadcast_id = $broadcast->id;
        $order->agreed_price = $response->proposed_price;
        $order->status       = 'accepted';
        $order->save();

        // order_date is a database default, so it is absent until reloaded.
        return $order->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Money
    |--------------------------------------------------------------------------
    */

    /**
     * quantity x agreed_price, kept as an exact string.
     *
     * Ordinary multiplication would promote the fixed-point value to a float
     * and reintroduce the rounding error the DECIMAL column exists to prevent,
     * so this uses arbitrary-precision arithmetic.
     */
    public function total(): string
    {
        return bcmul($this->agreed_price, (string) $this->quantity, 2);
    }

    public function displayTotal(): string
    {
        return 'RM'.$this->total();
    }

    /*
    |--------------------------------------------------------------------------
    | Source
    |--------------------------------------------------------------------------
    */

    public function isFromListing(): bool
    {
        return $this->listing_id !== null;
    }

    public function isFromBroadcast(): bool
    {
        return $this->broadcast_id !== null;
    }

    public function sourceLabel(): string
    {
        return $this->isFromListing()
            ? (string) $this->listing?->title
            : 'Broadcast: '.$this->broadcast?->category?->name;
    }

    /*
    |--------------------------------------------------------------------------
    | Lifecycle
    |--------------------------------------------------------------------------
    */

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * The single gate every status change passes through, so an invalid move
     * fails loudly instead of corrupting the record.
     */
    public function transitionTo(string $status): void
    {
        if (! $this->canTransitionTo($status)) {
            throw new RuntimeException("Cannot move an order from {$this->status} to {$status}.");
        }

        $this->status = $status;

        if ($status === 'delivered') {
            $this->delivered_at = now();
        }

        $this->save();
    }

    public function accept(): void
    {
        $this->transitionTo('accepted');
    }

    /**
     * Called when the seller verifies payment — never from a button. Sellers
     * start work the moment money arrives and would forget to press one.
     */
    public function startWork(): void
    {
        $this->transitionTo('in_progress');
    }

    public function markDelivered(): void
    {
        $this->transitionTo('delivered');
    }

    public function markReceived(): void
    {
        $this->transitionTo('completed');
    }

    /**
     * Only before payment is verified. Once the money has arrived the seller
     * has already begun, and cancelling would leave them out of pocket —
     * which is the joy-buyer case this system exists to prevent.
     */
    public function canBeCancelled(): bool
    {
        return $this->canTransitionTo('cancelled')
            && $this->payment?->status !== 'verified';
    }

    public function cancel(): void
    {
        if (! $this->canBeCancelled()) {
            throw new RuntimeException('This order can no longer be cancelled.');
        }

        $this->transitionTo('cancelled');
    }

    public function isComplete(): bool
    {
        return $this->status === 'completed';
    }

    /** A review may only be left once, and only on a completed order. */
    public function canBeReviewed(): bool
    {
        return $this->isComplete() && ! $this->review()->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /** Delivered orders the buyer never confirmed. The scheduled job's query. */
    public function scopeAutoCompletable(Builder $query): Builder
    {
        return $query->where('status', 'delivered')
                     ->where('delivered_at', '<=', now()->subMinutes(self::AUTO_COMPLETE_AFTER_MINUTES));
    }

    /** Still in play — neither finished nor called off. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['completed', 'cancelled']);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
