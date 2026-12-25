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

    protected $primaryKey = 'urgentReqID';

    /**
     * `buyerID` comes from the owning relation, never from a request.
     * `status` is driven by the application, and `urgentReqExpiresAt` by the database
     * default — neither is something a buyer may set.
     */
    protected $fillable = [
        'categoryID',
        'urgentReqDesc',
        'urgentReqCompensation',
    ];

    protected function casts(): array
    {
        return [
            'urgentReqCompensation' => 'decimal:2',
            'urgentReqExpiresAt'   => 'datetime',
        ];
    }

    /**
     * Raise a request.
     *
     * `status` and `urgentReqExpiresAt` are both computed by the database, so a model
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
            'categoryID'  => $categoryId,
            'urgentReqDesc'  => $description,
            'urgentReqCompensation' => $compensation,
        ]);

        $urgentRequest->buyerID = $buyer->buyerID;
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
        return $this->belongsTo(Buyer::class, 'buyerID', 'buyerID');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categoryID', 'categoryID');
    }

    /**
     * The order created when a seller accepted. Who accepted is read from
     * the order's sellerID rather than stored again on this table, so the
     * two can never disagree.
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'urgentReqID', 'urgentReqID');
    }

    /*
    |--------------------------------------------------------------------------
    | Expiry
    |--------------------------------------------------------------------------
    | Expiry has two representations: the `status` column and `urgentReqExpiresAt`.
    | `urgentReqExpiresAt` is the truth — it is correct the instant the deadline
    | passes. `status` would only become correct once a scheduled job updated
    | it, and that job is planned but not built yet,
    | so every query checks both and never trusts `status` alone.
    */

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('urgentReqStatus', 'active')
                     ->where('urgentReqExpiresAt', '>', now());
    }

    public function scopeLapsed(Builder $query): Builder
    {
        return $query->where('urgentReqStatus', 'active')
                     ->where('urgentReqExpiresAt', '<=', now());
    }

    /** Expired in meaning, even before the scheduled cleanup updates status. */
    public function scopeEffectivelyExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('urgentReqStatus', 'expired')
                ->orWhere(function (Builder $query) {
                    $query->where('urgentReqStatus', 'active')
                        ->where('urgentReqExpiresAt', '<=', now());
                });
        });
    }

    /** A seller accepted, and the order that followed was not cancelled. */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('urgentReqStatus', 'closed')
            ->whereDoesntHave('order', fn (Builder $order) => $order->where('orderStatus', 'cancelled'));
    }

    /** A seller accepted, but the order that followed was cancelled. */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('urgentReqStatus', 'closed')
            ->whereHas('order', fn (Builder $order) => $order->where('orderStatus', 'cancelled'));
    }

    public function isLive(): bool
    {
        return $this->urgentReqStatus === 'active' && $this->urgentReqExpiresAt->isFuture();
    }

    public function hasLapsed(): bool
    {
        return $this->urgentReqStatus === 'active' && $this->urgentReqExpiresAt->isPast();
    }

    public function secondsRemaining(): int
    {
        return max(0, (int) now()->diffInSeconds($this->urgentReqExpiresAt, false));
    }

    /**
     * Status shown to users; the deadline outranks a stale active column.
     *
     * "cancelled" is read from the order, not stored here, so the request
     * and its order can never disagree. Lists should eager load `order`.
     */
    public function effectiveStatus(): string
    {
        if ($this->urgentReqStatus === 'closed') {
            return $this->order?->orderStatus === 'cancelled' ? 'cancelled' : 'closed';
        }

        return ($this->urgentReqStatus === 'expired' || $this->hasLapsed()) ? 'expired' : 'active';
    }

    /**
     * Closed because a seller accepted. Distinct from expiring unanswered.
     */
    public function close(): void
    {
        $this->urgentReqStatus = "closed";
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
     * request already closed. UNIQUE(orders.urgentReqID) backs this up in
     * the database.
     */
    public function acceptBy(Seller $seller): Order
    {
        return DB::transaction(function () use ($seller) {
            $urgentRequest = self::query()->whereKey($this->urgentReqID)->lockForUpdate()->firstOrFail();

            // Share-lock both accounts before any other read, for the same
            // reason as Order::fromItem(): an administrator suspending
            // either student must not miss the order created here.
            [$buyerUser, $sellerUser] = Order::lockParties((int) $urgentRequest->buyerID, (int) $seller->sellerID);

            if ($urgentRequest->urgentReqStatus === 'closed' || $urgentRequest->order()->exists()) {
                throw new RuntimeException('Another seller has already accepted this request.');
            }

            if (! $urgentRequest->isLive()) {
                throw new RuntimeException('This request has expired.');
            }

            // The identifier is the same value at every level of the
            // hierarchy, so this also stops a student taking their own request.
            if ($urgentRequest->buyerID === $seller->sellerID) {
                throw new RuntimeException('You cannot accept your own request.');
            }

            if ($urgentRequest->urgentReqCompensation === null) {
                throw new RuntimeException('This request has no price to accept.');
            }

            // A suspended buyer could never pay, so the order would only
            // strand the seller.
            if (! $buyerUser->isVerified()) {
                throw new RuntimeException('This request is no longer available.');
            }

            // Read now, inside the lock: the seller may have turned urgent
            // requests off or paused their last item in this category since
            // the feed showed them this request. The locked account row is
            // checked as well, because matchesSeller() reads a snapshot.
            if (! $sellerUser->isVerified() || ! $urgentRequest->matchesSeller($seller->sellerID)) {
                throw new RuntimeException('You can no longer accept this request. You need urgent requests turned on and an available item in this category.');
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
        $this->urgentReqStatus = "expired";
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Matching — the one rule for which sellers a request reaches
    |--------------------------------------------------------------------------
    | A seller matches a request when they:
    |   - have urgent requests turned on (sellers.isAvailable);
    |   - have an orderable item in its category (Item::available():
    |     not paused, not removed by an admin, not deleted, seller verified);
    |   - are not the buyer who posted it;
    | and the buyer who posted it is still verified (a suspended buyer's
    | request would create an order nobody can pay).
    | A seller's categories are implied by the items they publish, so no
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
        if (! $seller->isAvailable || ! $seller->sellerActive) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('buyerID', '!=', $seller->sellerID)
            ->whereHas('buyer.user', fn (Builder $user) => $user->where('accountStatus', 'verified'))
            ->whereIn('categoryID', $seller->items()->available()->select('categoryID'));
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
            ->where('sellerID', '!=', $this->buyerID)
            // No seller matches a request whose buyer is no longer verified.
            ->whereExists(fn ($buyer) => $buyer
                ->from('users')
                ->where('userID', $this->buyerID)
                ->where('accountStatus', 'verified'))
            ->whereHas('items', fn (Builder $item) => $item
                ->available()
                ->where('categoryID', $this->categoryID));
    }

    /** Reads the database now, so it sees changes made after a page loaded. */
    public function matchesSeller(int $sellerId): bool
    {
        return $this->targetSellers()->whereKey($sellerId)->exists();
    }
}
