<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something a seller offers — a service or a physical item. Both live here
 * because the ordering flow is identical; categories.type records which is
 * which.
 *
 * SoftDeletes: a seller's Delete only stamps itemDeletedAt. Every ordinary query
 * (browse, the seller's own list, urgent request matching, admin directory) then
 * skips the row automatically, while orders still reach it for history.
 */
class Item extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    protected $primaryKey = 'itemID';

    /** The soft-delete stamp is itemDeletedAt, not Laravel's default deleted_at. */
    public const DELETED_AT = 'itemDeletedAt';

    /*
     | The only reasons an item can refuse an order (see orderRefusalFor()).
     | "Withdrawn" covers every way the item left the market: the seller
     | paused it, the seller deleted it, or an administrator removed it.
     */
    public const REFUSED_OWN                = 'own';
    public const REFUSED_WITHDRAWN          = 'withdrawn';
    public const REFUSED_SELLER_UNAVAILABLE = 'seller_unavailable';

    /*
     | Not about the item: the buyer's own account was suspended while the
     | checkout request was already in flight. Order::fromItem() checks it
     | on the share-locked account row; the active-account middleware ends the
     | session on the next request.
     */
    public const REFUSED_BUYER_INACTIVE     = 'buyer_inactive';

    /**
     * `sellerID` is absent deliberately. Items are created through the
     * owning seller ($seller->items()->create([...])), so the owner comes
     * from the authenticated user and can never arrive in a request.
     *
     * `categoryID` IS fillable — the seller genuinely chooses it, and the
     * foreign key rejects any value that is not a real category.
     */
    protected $fillable = [
        'categoryID',
        'itemTitle',
        'itemDesc',
        'itemPrice',
        'itemPriceUnit',
        'itemImage',
        'availabilityStatus',
    ];

    protected function casts(): array
    {
        // MySQL hands DECIMAL back as a string to preserve precision. Casting
        // to float here would reintroduce exactly the rounding error the
        // DECIMAL column was chosen to avoid, so it stays a fixed-point string.
        return [
            'itemPrice' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'sellerID', 'sellerID');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categoryID', 'categoryID');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'itemID', 'itemID');
    }

    /**
     * This item's visible reviews, reached through its orders. The product
     * rating is their average; the seller's rating is Seller::reviews().
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Order::class, 'itemID', 'orderID', 'itemID', 'orderID')
            ->where('reviews.reviewStatus', 'visible');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ItemOption::class, 'itemID', 'itemID')->orderBy('itemOptionID');
    }

    /** Uses an eager-loaded count/collection when available to avoid N+1 queries. */
    public function hasOptions(): bool
    {
        if (array_key_exists('options_count', $this->attributes)) {
            return (int) $this->attributes['options_count'] > 0;
        }

        if ($this->relationLoaded('options')) {
            return $this->options->isNotEmpty();
        }

        return $this->options()->exists();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes — the browse screen (UC09 View Product and Service) is built from these
    |--------------------------------------------------------------------------
    */

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('availabilityStatus', 'available')
            ->where('moderationStatus', 'visible')
            // A seller who turned selling off keeps their items, hidden.
            ->whereHas('seller', fn (Builder $seller) => $seller->where('sellerActive', true))
            ->whereHas('seller.user', fn (Builder $user) => $user->where('accountStatus', 'verified'));
    }

    public function scopeInCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('categoryID', $categoryId);
    }

    /**
     * Keyword search across the item's own text and the seller's name, so
     * "Danish" finds everything Danish is offering.
     *
     * The outer closure groups the OR conditions. Without it a later
     * ->where('availabilityStatus', 'available') would bind to the last OR
     * branch instead of the whole query, and withdrawn items would leak
     * into the results.
     *
     * The seller's name is not a column on this table - it lives on `users`,
     * two levels up the hierarchy. orWhereHas compiles to an EXISTS subquery
     * rather than a join, so an item is still returned only once however
     * the match was made.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $q) use ($term) {
            $q->where('itemTitle', 'like', "%{$term}%")
              ->orWhere('itemDesc', 'like', "%{$term}%")
              ->orWhereHas('seller.user', function (Builder $user) use ($term) {
                  $user->where('userName', 'like', "%{$term}%");
              });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Behaviour
    |--------------------------------------------------------------------------
    */

    public function isAvailable(): bool
    {
        return $this->availabilityStatus === 'available';
    }

    /** Account suspension blocks new sales; urgent request opt-out does not. */
    public function isOrderable(): bool
    {
        return $this->orderRefusalFor(null) === null;
    }

    /**
     * UC10 Place Order: the one rule for "can this person order this item?".
     * Returns null when they can, otherwise one REFUSED_* reason.
     *
     * The item page asks it to choose the form or a notice, and
     * Order::fromItem() asks it again on the locked row, so the page and
     * the checkout can never disagree. $buyerId may be null for a visitor.
     * sellerID, buyerID and users.id are the same value at every level of
     * the hierarchy, so comparing them needs no join.
     */
    public function orderRefusalFor(?int $buyerId): ?string
    {
        if ($buyerId !== null && (int) $this->sellerID === $buyerId) {
            return self::REFUSED_OWN;
        }

        if ($this->trashed() || ! $this->isAvailable() || $this->isRemovedByAdmin()) {
            return self::REFUSED_WITHDRAWN;
        }

        if (! $this->seller->sellerActive || ! $this->seller->user->isVerified()) {
            return self::REFUSED_SELLER_UNAVAILABLE;
        }

        return null;
    }

    public function isRemovedByAdmin(): bool
    {
        return $this->moderationStatus === 'removed';
    }

    /**
     * UC28: why an administrator may not remove this item yet, or null.
     *
     * Removal waits until no order on it is still in play (pending,
     * accepted, in_progress or delivered). Otherwise the seller could keep
     * accepting and fulfilling orders on content that was taken down, and
     * the buyer's order would sit on an item nobody can see. The admin page
     * asks this to hide the button; removeByAdmin() asks it again under the
     * row lock, which Order::fromItem() also takes, so no order can slip
     * in between the check and the save.
     */
    public function removalBlockReason(): ?string
    {
        $open = $this->orders()->open()->count();

        if ($open === 0) {
            return null;
        }

        return "This item has {$open} open ".($open === 1 ? 'order' : 'orders')
            .'. Remove it once every order is completed or cancelled.';
    }

    /** Hide prohibited content without destroying transaction history. */
    public function removeByAdmin(): void
    {
        $reason = $this->removalBlockReason();
        if ($reason !== null) {
            throw new \RuntimeException($reason);
        }

        $this->moderationStatus = 'removed';
        $this->save();
    }

    /** Undo a moderation mistake; the seller's own availability is preserved. */
    public function restoreByAdmin(): void
    {
        $this->moderationStatus = 'visible';
        $this->save();
    }

    /**
     * Pause: the item stays in the seller's list and can be resumed.
     * Deleting (soft delete) is the permanent withdrawal.
     */
    public function markUnavailable(): void
    {
        $this->update(['availabilityStatus' => 'unavailable']);
    }

    public function markAvailable(): void
    {
        if ($this->isRemovedByAdmin()) {
            throw new \RuntimeException('An administrator removed this item. It cannot be republished.');
        }

        $this->update(['availabilityStatus' => 'available']);
    }

    /**
     * "RM5.00 per delivery". itemPriceUnit is a label, not a number, so it is
     * only ever concatenated — never used in arithmetic.
     */
    public function displayPrice(): string
    {
        return ($this->hasOptions() ? 'From ' : '')
            .'RM'.$this->itemPrice
            .($this->itemPriceUnit ? ' '.$this->itemPriceUnit : '');
    }
}
