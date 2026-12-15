<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * A student who publishes items and accepts urgent requests. Overlaps with
 * Buyer — the same person routinely has a row in both tables.
 */
class Seller extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'sellerID';

    public $incrementing = false;

    protected $fillable = [
        'qrCodePath',
        'isAvailable',
    ];

    protected function casts(): array
    {
        // MySQL stores this as tinyint(1); the cast returns a real boolean.
        return [
            'isAvailable' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The Student this seller role belongs to. This is the real foreign key.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'sellerID', 'studentID');
    }

    /**
     * Convenience hop straight to the User — the identifier is the same value
     * at every level of the hierarchy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sellerID', 'userID');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'sellerID', 'sellerID');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'sellerID', 'sellerID');
    }

    /**
     * Every review this seller has earned, reached through their orders.
     * Reviews carry no sellerID of their own, so the path is
     * sellers -> orders -> reviews.
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            Review::class,   // the far model
            Order::class,    // the model in between
            'sellerID',     // FK on orders pointing at this seller
            'orderID',      // FK on reviews pointing at the order
            'sellerID',     // local key on this model
            'orderID'        // local key on orders
        )->where('reviews.reviewStatus', 'visible');
    }

    /**
     * The seller rating, computed on demand.
     *
     * There is deliberately no rating column on any table. A stored average
     * would drift the moment a review was edited or removed; this cannot.
     * Null means no reviews yet, which is different from a rating of zero.
     */
    public function averageRating(): ?float
    {
        $average = $this->reviews()->avg('reviewRating');

        return $average === null ? null : round((float) $average, 2);
    }

    public function reviewCount(): int
    {
        return $this->reviews()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Sellers currently accepting URGENT REQUEST work.
     *
     * This flag governs urgent request targeting only. It deliberately does not
     * hide the seller's items from the marketplace: a student can keep
     * selling normally while opting out of urgent requests, which is the
     * common case - they are in class, not off campus.
     *
     * A seller who wants to stop selling altogether marks their individual
     * items unavailable, which is a per-item decision they already
     * control. So UC09 View Product and Service filters on items.availabilityStatus, and
     * only urgent request routing filters on this.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('isAvailable', true);
    }
}
