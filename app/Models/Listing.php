<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something a seller offers — a service or a physical item. Both live here
 * because the ordering flow is identical; categories.type records which is
 * which.
 *
 * SoftDeletes: a seller's Delete only stamps deleted_at. Every ordinary query
 * (browse, the seller's own list, urgent request matching, admin directory) then
 * skips the row automatically, while orders still reach it for history.
 */
class Listing extends Model
{
    use SoftDeletes;

    public $timestamps = false;

    /*
     | The only reasons a listing can refuse an order (see orderRefusalFor()).
     | "Withdrawn" covers every way the listing left the market: the seller
     | paused it, the seller deleted it, or an administrator removed it.
     */
    public const REFUSED_OWN                = 'own';
    public const REFUSED_WITHDRAWN          = 'withdrawn';
    public const REFUSED_SELLER_UNAVAILABLE = 'seller_unavailable';

    /**
     * `seller_id` is absent deliberately. Listings are created through the
     * owning seller ($seller->listings()->create([...])), so the owner comes
     * from the authenticated user and can never arrive in a request.
     *
     * `category_id` IS fillable — the seller genuinely chooses it, and the
     * foreign key rejects any value that is not a real category.
     */
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'price',
        'price_unit',
        'image_path',
        'availability_status',
    ];

    protected function casts(): array
    {
        // MySQL hands DECIMAL back as a string to preserve precision. Casting
        // to float here would reintroduce exactly the rounding error the
        // DECIMAL column was chosen to avoid, so it stays a fixed-point string.
        return [
            'price' => 'decimal:2',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'seller_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'listing_id', 'id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ListingOption::class)->orderBy('id');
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
        return $query->where('availability_status', 'available')
            ->where('moderation_status', 'visible')
            ->whereHas('seller.user', fn (Builder $user) => $user->where('account_status', 'verified'));
    }

    public function scopeInCategory(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Keyword search across the listing's own text and the seller's name, so
     * "Danish" finds everything Danish is offering.
     *
     * The outer closure groups the OR conditions. Without it a later
     * ->where('availability_status', 'available') would bind to the last OR
     * branch instead of the whole query, and withdrawn listings would leak
     * into the results.
     *
     * The seller's name is not a column on this table - it lives on `users`,
     * two levels up the hierarchy. orWhereHas compiles to an EXISTS subquery
     * rather than a join, so a listing is still returned only once however
     * the match was made.
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhereHas('seller.user', function (Builder $user) use ($term) {
                  $user->where('name', 'like', "%{$term}%");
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
        return $this->availability_status === 'available';
    }

    /** Account suspension blocks new sales; urgent request opt-out does not. */
    public function isOrderable(): bool
    {
        return $this->orderRefusalFor(null) === null;
    }

    /**
     * UC10 Place Order: the one rule for "can this person order this listing?".
     * Returns null when they can, otherwise one REFUSED_* reason.
     *
     * The listing page asks it to choose the form or a notice, and
     * Order::fromListing() asks it again on the locked row, so the page and
     * the checkout can never disagree. $buyerId may be null for a visitor.
     * seller_id, buyer_id and users.id are the same value at every level of
     * the hierarchy, so comparing them needs no join.
     */
    public function orderRefusalFor(?int $buyerId): ?string
    {
        if ($buyerId !== null && (int) $this->seller_id === $buyerId) {
            return self::REFUSED_OWN;
        }

        if ($this->trashed() || ! $this->isAvailable() || $this->isRemovedByAdmin()) {
            return self::REFUSED_WITHDRAWN;
        }

        if (! $this->seller->user->isVerified()) {
            return self::REFUSED_SELLER_UNAVAILABLE;
        }

        return null;
    }

    public function isRemovedByAdmin(): bool
    {
        return $this->moderation_status === 'removed';
    }

    /** Hide prohibited content without destroying transaction history. */
    public function removeByAdmin(): void
    {
        $this->moderation_status = 'removed';
        $this->save();
    }

    /** Undo a moderation mistake; the seller's own availability is preserved. */
    public function restoreByAdmin(): void
    {
        $this->moderation_status = 'visible';
        $this->save();
    }

    /**
     * Pause: the listing stays in the seller's list and can be resumed.
     * Deleting (soft delete) is the permanent withdrawal.
     */
    public function markUnavailable(): void
    {
        $this->update(['availability_status' => 'unavailable']);
    }

    public function markAvailable(): void
    {
        if ($this->isRemovedByAdmin()) {
            throw new \RuntimeException('An administrator removed this listing. It cannot be republished.');
        }

        $this->update(['availability_status' => 'available']);
    }

    /**
     * "RM5.00 per delivery". price_unit is a label, not a number, so it is
     * only ever concatenated — never used in arithmetic.
     */
    public function displayPrice(): string
    {
        return ($this->hasOptions() ? 'From ' : '')
            .'RM'.$this->price
            .($this->price_unit ? ' '.$this->price_unit : '');
    }
}
