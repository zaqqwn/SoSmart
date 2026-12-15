<?php

namespace App\Models;

use App\Enums\OrderStep;
use App\Exceptions\ItemNotOrderable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Where both order paths converge. An order comes from either an item or a
 * urgent request — never both, never neither — and from that point on the two are
 * indistinguishable, so payment and review logic is written once.
 */
class Order extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'orderID';

    /**
     * The buyer chooses only these two. Everything else — both parties, the
     * source, the price, the status — is set by application logic.
     *
     * `agreedPrice` is especially deliberate: it is copied from the item
     * or the winning bid, never accepted from a request, or a buyer could
     * name their own price.
     */
    protected $fillable = [
        'orderQuantity',
        'orderNotes',
    ];

    protected function casts(): array
    {
        return [
            'agreedPrice' => 'decimal:2',
            'orderDate'   => 'datetime',
            'orderDeliveredAt' => 'datetime',
        ];
    }

    /**
     * How long a delivered order waits for the buyer to confirm before it is
     * completed on their behalf. The scheduled job that will do this is
     * planned but NOT built yet, so today the buyer must confirm by hand.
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
        return $this->belongsTo(Buyer::class, 'buyerID', 'buyerID');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'sellerID', 'sellerID');
    }

    /**
     * Null on an urgent-request-derived order. Includes items the seller has
     * since deleted, so an order always shows what was bought.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'itemID', 'itemID')->withTrashed();
    }

    /** Null on an item-derived order. */
    public function urgentRequest(): BelongsTo
    {
        return $this->belongsTo(UrgentRequest::class, 'urgentReqID', 'urgentReqID');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'orderID', 'orderID');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'orderID', 'orderID');
    }

    /*
    |--------------------------------------------------------------------------
    | Creation — the two paths
    |--------------------------------------------------------------------------
    | These exist so the price snapshot and the seller can never be taken from
    | request input. Both are read from the source record.
    */

    public static function fromItem(
        Buyer $buyer,
        Item $item,
        int $quantity = 1,
        ?string $notes = null,
        ?int $itemOptionId = null
    ): self
    {
        return DB::transaction(function () use ($buyer, $item, $quantity, $notes, $itemOptionId) {
            // Serialises buyer checkout with seller option edits, pausing,
            // deleting and admin removal. withTrashed() so an item deleted
            // mid-checkout is refused with a reason rather than a 404.
            $lockedItem = Item::withTrashed()->whereKey($item->itemID)->lockForUpdate()->firstOrFail();

            // Both parties' account rows are share-locked before anything
            // else is read. Suspension locks the same row for update and only
            // proceeds while the student has no open order, so it either
            // waits for this order to exist (and is refused) or finishes
            // first (and this order is refused below).
            [$sellerUser, $buyerUser] = self::lockParties((int) $lockedItem->sellerID, (int) $buyer->buyerID);
            $lockedItem->seller->setRelation('user', $sellerUser);

            if (! $buyerUser->isVerified()) {
                throw new ItemNotOrderable(Item::REFUSED_BUYER_INACTIVE);
            }

            // Checked on the locked row, not on the caller's copy: whatever
            // the page showed a moment ago, this is the state the order uses.
            $refusal = $lockedItem->orderRefusalFor((int) $buyer->buyerID);
            if ($refusal !== null) {
                throw new ItemNotOrderable($refusal);
            }

            $optionQuery = $lockedItem->options();
            $hasOptions = $optionQuery->exists();
            $option = $itemOptionId === null ? null : $optionQuery->whereKey($itemOptionId)->first();

            if (($hasOptions && $option === null) || (! $hasOptions && $itemOptionId !== null)) {
                throw new RuntimeException('Choose a valid option for this item.');
            }

            $order = new self(['orderQuantity' => $quantity, 'orderNotes' => $notes]);

            $order->buyerID        = $buyer->buyerID;
            $order->sellerID       = $lockedItem->sellerID;
            $order->itemID      = $lockedItem->itemID;
            $order->agreedPrice    = $option?->optionPrice ?? $lockedItem->itemPrice;
            $order->selectedOption = $option?->optionName;
            $order->orderStatus          = 'pending';
            $order->save();

            // orderDate is a database default, so it is absent until reloaded.
            return $order->refresh();
        });
    }

    /**
     * Share-locks two account rows and returns them in the order given.
     *
     * Shared locks do not block each other, so two checkouts never wait on
     * one another; only an administrator's suspension (a FOR UPDATE lock on
     * one of these rows) waits, or is waited for. Must be called inside the
     * caller's transaction.
     *
     * @return array{0: User, 1: User}
     */
    public static function lockParties(int $firstUserId, int $secondUserId): array
    {
        $users = User::query()
            ->whereKey([$firstUserId, $secondUserId])
            ->sharedLock()
            ->get()
            ->keyBy('userID');

        return [$users[$firstUserId], $users[$secondUserId]];
    }

    /**
     * Opens at `accepted`, not `pending`: the buyer named the price and the
     * seller accepted it, so both parties have already agreed. Asking the
     * seller to accept again would be asking twice.
     *
     * The price is the whole job, so the order has one unit.
     */
    public static function fromUrgentRequest(UrgentRequest $urgentRequest, Seller $seller): self
    {
        $order = new self(['orderQuantity' => 1]);

        $order->buyerID     = $urgentRequest->buyerID;
        $order->sellerID    = $seller->sellerID;
        $order->urgentReqID = $urgentRequest->urgentReqID;
        $order->agreedPrice = $urgentRequest->urgentReqCompensation;
        $order->orderStatus       = 'accepted';
        $order->save();

        // orderDate is a database default, so it is absent until reloaded.
        return $order->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Money
    |--------------------------------------------------------------------------
    */

    /**
     * quantity x agreedPrice, kept as an exact string.
     *
     * Ordinary multiplication would promote the fixed-point value to a float
     * and reintroduce the rounding error the DECIMAL column exists to prevent,
     * so this uses arbitrary-precision arithmetic.
     */
    public function total(): string
    {
        return bcmul($this->agreedPrice, (string) $this->orderQuantity, 2);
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

    /**
     * Whether this user is one of the two parties on the order.
     *
     * buyerID and sellerID hold the same value as users.id — the identifier
     * is shared all the way down the hierarchy — so no join is needed.
     *
     * Used to decide who may look at the payment receipt, which is a private
     * financial document rather than something served from the public disk.
     */
    public function involves(?User $user): bool
    {
        return $user !== null
            && ((int) $this->buyerID === (int) $user->userID
                || (int) $this->sellerID === (int) $user->userID);
    }

    public function isFromItem(): bool
    {
        return $this->itemID !== null;
    }

    public function isFromUrgentRequest(): bool
    {
        return $this->urgentReqID !== null;
    }

    public function sourceLabel(): string
    {
        return $this->isFromItem()
            ? (string) $this->item?->itemTitle
            : 'Urgent request: '.$this->urgentRequest?->category?->categoryName;
    }

    /*
    |--------------------------------------------------------------------------
    | Lifecycle
    |--------------------------------------------------------------------------
    */

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->orderStatus] ?? [], true);
    }

    /**
     * The single gate every status change passes through, so an invalid move
     * fails loudly instead of corrupting the record.
     */
    public function transitionTo(string $status, ?string $requiredCurrentStatus = null): void
    {
        DB::transaction(function () use ($status, $requiredCurrentStatus) {
            $order = self::whereKey($this->orderID)->lockForUpdate()->firstOrFail();

            if (! $order->canTransitionTo($status)
                || ($requiredCurrentStatus !== null && $order->orderStatus !== $requiredCurrentStatus)) {
                throw new RuntimeException("Cannot move an order from {$order->orderStatus} to {$status}.");
            }

            if ($status === 'cancelled' && $order->payment?->isVerified()) {
                throw new RuntimeException('A paid order cannot be cancelled.');
            }

            if ($status === 'in_progress' && ! $order->payment?->isVerified()) {
                throw new RuntimeException('Payment must be verified before work starts.');
            }

            $order->orderStatus = $status;
            if ($status === 'delivered') {
                $order->orderDeliveredAt = now();
            }
            $order->save();
        });

        $this->refresh();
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
            && $this->payment?->paymentStatus !== 'verified';
    }

    public function cancel(): void
    {
        if (! $this->canBeCancelled()) {
            throw new RuntimeException('This order can no longer be cancelled.');
        }

        $this->transitionTo('cancelled');
    }

    /**
     * The seller turning an order down.
     *
     * Lands on the same status as a buyer cancelling, but the precondition is
     * different and narrower: only while the order is still pending. Once the
     * seller has accepted, the buyer may already have paid, and a seller
     * walking away at that point is deliberately not supported.
     */
    public function canBeDeclined(): bool
    {
        return $this->orderStatus === 'pending';
    }

    public function decline(): void
    {
        if (! $this->canBeDeclined()) {
            throw new RuntimeException('Only an order still waiting to be accepted can be declined.');
        }

        $this->transitionTo('cancelled', 'pending');
    }

    /*
    |--------------------------------------------------------------------------
    | Where the order is, and whose move it is
    |--------------------------------------------------------------------------
    */

    /**
     * The one place that turns the order status and the payment status into
     * the moment the order is in. Every order screen reads this instead of
     * combining the two columns itself.
     *
     * "accepted" with a verified payment cannot normally exist (verifying
     * moves the order to in_progress in the same transaction), so it falls to
     * AwaitingPayment only as a safe default.
     */
    public function step(): OrderStep
    {
        return match ($this->orderStatus) {
            'pending'     => OrderStep::Placed,
            'accepted'    => match (true) {
                $this->payment?->isPending() === true  => OrderStep::ReceiptToCheck,
                $this->payment?->isRejected() === true => OrderStep::ReceiptRejected,
                default                                => OrderStep::AwaitingPayment,
            },
            'in_progress' => OrderStep::InProgress,
            'delivered'   => OrderStep::Delivered,
            'completed'   => OrderStep::Completed,
            default       => OrderStep::Cancelled,
        };
    }

    /** The seller is holding the order up: accept, check a receipt, or do the job. */
    public function needsSellerAction(): bool
    {
        return $this->step()->whoseMove() === 'seller';
    }

    /**
     * The buyer is holding the order up: pay, upload again, or confirm receipt.
     *
     * Display only. It marks rows on My orders; the open-order count in the
     * navigation keeps its own meaning and does not use it.
     */
    public function needsBuyerAction(): bool
    {
        return $this->step()->whoseMove() === 'buyer';
    }

    /**
     * What $viewer ('buyer' or 'seller') reads about the current step, with
     * names and the total filled in: the page's big word, the list-row line
     * (null when there is nothing to say) and the next-step panel sentence.
     * 'yours' is true when it is the viewer's move. The sentences live in
     * lang/en/order-steps.php.
     */
    public function stepWords(string $viewer): array
    {
        $step   = $this->step();
        $seller = $this->seller->user->userName;
        $key    = "order-steps.{$viewer}.{$step->value}";

        $replace = [
            'buyer'        => $this->buyer->user->userName,
            'seller'       => $seller,
            'seller_first' => Str::before(trim($seller), ' '),
            'total'        => $this->displayTotal(),
            'review'       => $step === OrderStep::Completed && $viewer === 'buyer'
                ? __('order-steps.buyer.'.($this->review ? 'review_submitted' : 'review_invite'))
                : '',
        ];

        $row = __("{$key}.row", $replace);

        return [
            'word'  => __("{$key}.word", $replace),
            'row'   => $row === '' ? null : $row,
            'panel' => trim(__("{$key}.panel", $replace)),
            'yours' => $step->whoseMove() === $viewer,
        ];
    }

    /**
     * Same rule as needsSellerAction() for counts and filters, in SQL so the
     * badge does not load every order. OrderStepTest checks they agree.
     */
    public function scopeNeedsSellerAction(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereIn('orderStatus', ['pending', 'in_progress'])
                ->orWhere(function (Builder $query) {
                    $query->where('orderStatus', 'accepted')
                        ->whereHas('payment', fn (Builder $payment) => $payment->where('paymentStatus', 'pending'));
                });
        });
    }

    public function isComplete(): bool
    {
        return $this->orderStatus === 'completed';
    }

    /** A review may only be left once, and only on a completed order. */
    public function canBeReviewed(): bool
    {
        return $this->isComplete() && ! $this->review()->exists();
    }

    /**
     * Record the buyer's one final review.
     *
     * Locking the order makes two stale/double-clicked forms serialize. The
     * second request then sees the first review and is refused before the
     * database UNIQUE(orderID) constraint needs to intervene.
     */
    public function leaveReview(int $rating, ?string $reviewText = null): Review
    {
        return DB::transaction(function () use ($rating, $reviewText) {
            $order = self::query()->whereKey($this->orderID)->lockForUpdate()->firstOrFail();

            if (! $order->isComplete()) {
                throw new RuntimeException('Only a completed order can be reviewed.');
            }

            if ($order->review()->exists()) {
                throw new RuntimeException('This order already has a review.');
            }

            return $order->review()->create([
                'reviewRating' => $rating,
                'reviewDesc' => $reviewText,
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /** Delivered orders the buyer never confirmed. The query for the planned (not yet built) scheduled job. */
    public function scopeAutoCompletable(Builder $query): Builder
    {
        return $query->where('orderStatus', 'delivered')
                     ->where('orderDeliveredAt', '<=', now()->subMinutes(self::AUTO_COMPLETE_AFTER_MINUTES));
    }

    /** Still in play — neither finished nor called off. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNotIn('orderStatus', ['completed', 'cancelled']);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('orderStatus', $status);
    }
}
