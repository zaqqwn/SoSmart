<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * An urgent request pushed to matching sellers — the flagship feature.
 *
 * The buyer names the price up front and the first matching seller to accept
 * it gets the job. There is no bidding: inside a five-minute window, one
 * fixed price is easier for both sides to understand than comparing offers.
 */
class UrgentRequest extends Model
{
    public $timestamps = false;

    /**
     * `buyer_id` comes from the owning relation, never from a request.
     * `status` is driven by the application, and `expires_at` by the database
     * default — neither is something a buyer may set.
     */
    protected $fillable = [
        'category_id',
        'description',
        'compensation',
    ];

    protected function casts(): array
    {
        return [
            'compensation' => 'decimal:2',
            'expires_at'   => 'datetime',
        ];
    }

    /**
     * Raise a request.
     *
     * `status` and `expires_at` are both computed by the database, so a model
     * created any other way has neither until it is reloaded — and isLive()
     * would then compare against nulls and return false on an urgent request that
     * was posted a moment ago.
     *
     * This is a factory rather than a model event on purpose: seeders and
     * tests mute model events with WithoutModelEvents, so an event hook cannot
     * be relied on for something correctness depends on.
     */
    public static function raise(
        Buyer $buyer,
        int $categoryId,
        string $compensation,
        ?string $description = null
    ): self {
        $urgentRequest = new self([
            'category_id'  => $categoryId,
            'description'  => $description,
            'compensation' => $compensation,
        ]);

        $urgentRequest->buyer_id = $buyer->buyer_id;
        $urgentRequest->save();

        return $urgentRequest->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Buyer::class, 'buyer_id', 'buyer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * The order created when a seller accepted. Who accepted is read from
     * the order's seller_id rather than stored again on this table, so the
     * two can never disagree.
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'urgent_request_id', 'id');
    }

    /*
    |--------------------------------------------------------------------------
    | Expiry
    |--------------------------------------------------------------------------
    | Expiry has two representations: the `status` column and `expires_at`.
    | `expires_at` is the truth — it is correct the instant the deadline
    | passes. `status` would only become correct once a scheduled job updated
    | it, and that job is planned but not built yet,
    | so every query checks both and never trusts `status` alone.
    */

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', 'active')
                     ->where('expires_at', '>', now());
    }

    public function scopeLapsed(Builder $query): Builder
    {
        return $query->where('status', 'active')
                     ->where('expires_at', '<=', now());
    }

    /** Expired in meaning, even before the scheduled cleanup updates status. */
    public function scopeEffectivelyExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('status', 'expired')
                ->orWhere(function (Builder $query) {
                    $query->where('status', 'active')
                        ->where('expires_at', '<=', now());
                });
        });
    }

    public function isLive(): bool
    {
        return $this->status === 'active' && $this->expires_at->isFuture();
    }

    public function hasLapsed(): bool
    {
        return $this->status === 'active' && $this->expires_at->isPast();
    }

    public function secondsRemaining(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    /** Status shown to users; the deadline outranks a stale active column. */
    public function effectiveStatus(): string
    {
        if ($this->status === 'closed') {
            return 'closed';
        }

        return ($this->status === 'expired' || $this->hasLapsed()) ? 'expired' : 'active';
    }

    /**
     * Closed because a seller accepted. Distinct from expiring unanswered.
     */
    public function close(): void
    {
        $this->status = "closed";
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Acceptance
    |--------------------------------------------------------------------------
    */

    /**
     * A seller takes the job at the buyer's price. First one wins.
     *
     * The urgent request row is locked first, so two sellers tapping Accept at the
     * same moment queue one behind the other: the second one then sees the
     * request already closed. UNIQUE(orders.urgent_request_id) backs this up in
     * the database.
     */
    public function acceptBy(Seller $seller): Order
    {
        return DB::transaction(function () use ($seller) {
            $urgentRequest = self::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if ($urgentRequest->status === 'closed' || $urgentRequest->order()->exists()) {
                throw new RuntimeException('Another seller has already accepted this request.');
            }

            if (! $urgentRequest->isLive()) {
                throw new RuntimeException('This request has expired.');
            }

            // The identifier is the same value at every level of the
            // hierarchy, so this also stops a student taking their own request.
            if ($urgentRequest->buyer_id === $seller->seller_id) {
                throw new RuntimeException('You cannot accept your own request.');
            }

            if ($urgentRequest->compensation === null) {
                throw new RuntimeException('This request has no price to accept.');
            }

            // Read now, inside the lock: the seller may have turned urgent
            // requests off or paused their last listing in this category since
            // the feed showed them this request.
            if (! $urgentRequest->matchesSeller($seller->seller_id)) {
                throw new RuntimeException('You can no longer accept this request. You need urgent requests turned on and an available listing in this category.');
            }

            $urgentRequest->close();
            $order = Order::fromUrgentRequest($urgentRequest, $seller);

            // Keep the caller's model in step with the locked copy.
            $this->setRawAttributes($urgentRequest->getAttributes(), true);

            return $order;
        });
    }

    public function markExpired(): void
    {
        $this->status = "expired";
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Matching — the one rule for which sellers a request reaches
    |--------------------------------------------------------------------------
    | A seller matches a request when they:
    |   - have urgent requests turned on (sellers.is_available);
    |   - have an orderable listing in its category (Listing::available():
    |     not paused, not removed by an admin, not deleted, seller verified);
    |   - are not the buyer who posted it.
    | A seller's categories are implied by the listings they publish, so no
    | seller-to-category table is needed.
    |
    | Three ways in, built from the same pieces:
    |   matchingSeller()  requests for one seller: Available work, the
    |                     navigation count
    |   targetSellers()   sellers for one request: the "matched N sellers"
    |                     message and phone alerts
    |   matchesSeller()   one seller, one request: acceptBy(), under the lock
    | AcceptUrgentRequestTest checks all three agree case by case.
    */

    public function scopeMatchingSeller(Builder $query, Seller $seller): Builder
    {
        if (! $seller->is_available) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('buyer_id', '!=', $seller->seller_id)
            ->whereIn('category_id', $seller->listings()->available()->select('category_id'));
    }

    /**
     * The buyer is excluded: the identifier is the same value at every level
     * of the hierarchy, so a student who both buys and sells would otherwise
     * be notified of their own request.
     */
    public function targetSellers(): Builder
    {
        return Seller::query()
            ->available()
            ->where('seller_id', '!=', $this->buyer_id)
            ->whereHas('listings', fn (Builder $listing) => $listing
                ->available()
                ->where('category_id', $this->category_id));
    }

    /** Reads the database now, so it sees changes made after a page loaded. */
    public function matchesSeller(int $sellerId): bool
    {
        return $this->targetSellers()->whereKey($sellerId)->exists();
    }
}
