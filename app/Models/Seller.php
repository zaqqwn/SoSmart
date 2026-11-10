<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * A student who publishes listings and answers broadcasts. Overlaps with
 * Buyer — the same person routinely has a row in both tables.
 */
class Seller extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'seller_id';

    public $incrementing = false;

    protected $fillable = [
        'qr_code_path',
        'is_available',
    ];

    protected function casts(): array
    {
        // MySQL stores this as tinyint(1); the cast returns a real boolean.
        return [
            'is_available' => 'boolean',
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
        return $this->belongsTo(Student::class, 'seller_id', 'student_id');
    }

    /**
     * Convenience hop straight to the User — the identifier is the same value
     * at every level of the hierarchy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id', 'id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'seller_id', 'seller_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'seller_id', 'seller_id');
    }

    public function broadcastResponses(): HasMany
    {
        return $this->hasMany(BroadcastResponse::class, 'seller_id', 'seller_id');
    }

    /**
     * Every review this seller has earned, reached through their orders.
     * Reviews carry no seller_id of their own, so the path is
     * sellers -> orders -> reviews.
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            Review::class,   // the far model
            Order::class,    // the model in between
            'seller_id',     // FK on orders pointing at this seller
            'order_id',      // FK on reviews pointing at the order
            'seller_id',     // local key on this model
            'id'             // local key on orders
        )->where('reviews.moderation_status', 'visible');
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
        $average = $this->reviews()->avg('rating');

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
     * Sellers currently accepting EMERGENCY BROADCAST work.
     *
     * This flag governs broadcast targeting only. It deliberately does not
     * hide the seller's listings from the marketplace: a student can keep
     * selling normally while opting out of urgent requests, which is the
     * common case - they are in class, not off campus.
     *
     * A seller who wants to stop selling altogether marks their individual
     * listings unavailable, which is a per-listing decision they already
     * control. So UC05 View Product and Service filters on listings.availability_status, and
     * only broadcast routing filters on this.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }
}
