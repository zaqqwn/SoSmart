<?php

namespace App\Models;

use App\Enums\UrgentRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * created any other way has neither until it is reloaded — and
     * isActive() would then read nulls on an urgent request that was posted a
     * moment ago.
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
    | Status
    |--------------------------------------------------------------------------
    | What a request shows depends on three facts:
    |   urgentReqStatus     active, accepted or expired
    |   urgentReqExpiresAt  the truth about time: a row past its deadline has
    |                       expired, whatever urgentReqStatus still says
    |   the order           cancelled or not; read from there, never stored here,
    |                       so the request and its order cannot disagree
    |
    | The rule is written twice, side by side: effectiveStatus() for a loaded
    | request, withStatus() in SQL for lists and counts.
    | UrgentRequestStatusTest checks that they agree in every situation.
    */

    /** The status everybody sees. Lists should eager load `order`. */
    public function effectiveStatus(): UrgentRequestStatus
    {
        if ($this->urgentReqStatus === 'accepted') {
            return $this->order?->orderStatus === 'cancelled'
                ? UrgentRequestStatus::Cancelled
                : UrgentRequestStatus::Accepted;
        }

        return $this->urgentReqStatus === 'active' && ! $this->urgentReqExpiresAt->isPast()
            ? UrgentRequestStatus::Active
            : UrgentRequestStatus::Expired;
    }

    /** The same rule in SQL. */
    public function scopeWithStatus(Builder $query, UrgentRequestStatus $status): Builder
    {
        $cancelledOrder = fn (Builder $order) => $order->where('orderStatus', 'cancelled');

        return match ($status) {
            UrgentRequestStatus::Active => $query
                ->where('urgentReqStatus', 'active')
                ->where('urgentReqExpiresAt', '>', now()),

            UrgentRequestStatus::Accepted => $query
                ->where('urgentReqStatus', 'accepted')
                ->whereDoesntHave('order', $cancelledOrder),

            UrgentRequestStatus::Cancelled => $query
                ->where('urgentReqStatus', 'accepted')
                ->whereHas('order', $cancelledOrder),

            // Grouped, so the OR cannot escape the caller's other conditions.
            UrgentRequestStatus::Expired => $query->where(fn (Builder $expired) => $expired
                ->where('urgentReqStatus', 'expired')
                ->orWhere(fn (Builder $late) => $late
                    ->where('urgentReqStatus', 'active')
                    ->where('urgentReqExpiresAt', '<=', now()))),
        };
    }

    /**
     * How many of these requests are in each status, for the filter tabs.
     *
     * @return array<string, int> keyed by status value
     */
    public static function statusCounts(Builder|HasMany $requests): array
    {
        $counts = [];

        foreach (UrgentRequestStatus::cases() as $status) {
            $counts[$status->value] = (clone $requests)->withStatus($status)->count();
        }

        return $counts;
    }

    public function isActive(): bool
    {
        return $this->effectiveStatus() === UrgentRequestStatus::Active;
    }

    public function secondsRemaining(): int
    {
        return max(0, (int) now()->diffInSeconds($this->urgentReqExpiresAt, false));
    }

    /** A seller took the request. Called by acceptBy(), under the lock. */
    public function markAccepted(): void
    {
        $this->urgentReqStatus = 'accepted';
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
     * request already accepted. UNIQUE(orders.urgentReqID) backs this up in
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

            if ($urgentRequest->urgentReqStatus === 'accepted' || $urgentRequest->order()->exists()) {
                throw new RuntimeException('Another seller has already accepted this request.');
            }

            if (! $urgentRequest->isActive()) {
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

            $urgentRequest->markAccepted();
            $order = Order::fromUrgentRequest($urgentRequest, $seller);

            // Keep the caller's model in step with the locked copy.
            $this->setRawAttributes($urgentRequest->getAttributes(), true);

            return $order;
        });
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
