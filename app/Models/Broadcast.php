<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An urgent request pushed to matching sellers — the flagship feature.
 *
 * Bidding is a single sealed round: each seller submits one offer and the
 * buyer picks. The five-minute window is what makes multi-round haggling
 * inappropriate here.
 */
class Broadcast extends Model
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
     * would then compare against nulls and return false on a broadcast that
     * was posted a moment ago.
     *
     * This is a factory rather than a model event on purpose: seeders and
     * tests mute model events with WithoutModelEvents, so an event hook cannot
     * be relied on for something correctness depends on.
     */
    public static function raise(
        Buyer $buyer,
        int $categoryId,
        ?string $description = null,
        ?string $compensation = null
    ): self {
        $broadcast = new self([
            'category_id'  => $categoryId,
            'description'  => $description,
            'compensation' => $compensation,
        ]);

        $broadcast->buyer_id = $buyer->buyer_id;
        $broadcast->save();

        return $broadcast->refresh();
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

    public function responses(): HasMany
    {
        return $this->hasMany(BroadcastResponse::class, 'broadcast_id', 'id');
    }

    /**
     * The winning bid. Derived from the responses rather than stored on this
     * table — an `accepted_by` column would duplicate mutable state and the
     * two copies could disagree.
     */
    public function acceptedResponse(): HasOne
    {
        return $this->hasOne(BroadcastResponse::class, 'broadcast_id', 'id')
                    ->where('status', 'accepted');
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class, 'broadcast_id', 'id');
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
     * Closed because a bid was accepted. Distinct from expiring unanswered.
     */
    public function close(): void
    {
        $this->status = "closed";
        $this->save();
    }

    public function markExpired(): void
    {
        $this->status = "expired";
        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    */

    /**
     * Who gets notified. A seller's categories are implied by the listings
     * they publish, so no seller-to-category table is needed — the
     * relationship already exists through `listings`.
     *
     * The buyer is excluded: the identifier is the same value at every level
     * of the hierarchy, so a student who both buys and sells would otherwise
     * be notified of their own request.
     */
    public function targetSellers(): Builder
    {
        return Seller::query()
            ->available()
            ->where('seller_id', '!=', $this->buyer_id)
            ->whereHas('listings', function (Builder $q) {
                $q->where('category_id', $this->category_id)
                  ->where('availability_status', 'available')
                  ->where('moderation_status', 'visible');
            })
            ->whereHas('user', function (Builder $q) {
                $q->where('account_status', 'verified');
            });
    }
}
