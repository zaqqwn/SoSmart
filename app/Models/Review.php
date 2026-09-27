<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One review per completed order — the unique key on order_id is what stops
 * rating inflation, since a buyer cannot review the same transaction twice to
 * lift a seller's score.
 *
 * There is no buyer_id or seller_id here. Both parties are reachable through
 * the order, and duplicating them would let the copies disagree with it.
 */
class Review extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'rating',
        'review_text',
    ];

    protected function casts(): array
    {
        return [
            'rating'      => 'integer',
            'review_date' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * The seller being rated, reached through the order that earned it.
     */
    public function seller(): ?Seller
    {
        return $this->order?->seller;
    }

    /**
     * The buyer who wrote it.
     */
    public function buyer(): ?Buyer
    {
        return $this->order?->buyer;
    }

    public function isRemovedByAdmin(): bool
    {
        return $this->moderation_status === 'removed';
    }

    public function removeByAdmin(): void
    {
        $this->moderation_status = 'removed';
        $this->save();
    }

    public function restoreByAdmin(): void
    {
        $this->moderation_status = 'visible';
        $this->save();
    }

    /** "★★★★☆" for display. */
    public function stars(): string
    {
        return str_repeat('★', $this->rating).str_repeat('☆', 5 - $this->rating);
    }
}
