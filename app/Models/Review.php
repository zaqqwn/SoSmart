<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One review per completed order — the unique key on orderID is what stops
 * rating inflation, since a buyer cannot review the same transaction twice to
 * lift a seller's score.
 *
 * There is no buyerID or sellerID here. Both parties are reachable through
 * the order, and duplicating them would let the copies disagree with it.
 */
class Review extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'reviewID';

    protected $fillable = [
        'reviewRating',
        'reviewDesc',
    ];

    protected function casts(): array
    {
        return [
            'reviewRating' => 'integer',
            'reviewDate'   => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'orderID', 'orderID');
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
        return $this->reviewStatus === 'removed';
    }

    public function removeByAdmin(): void
    {
        $this->reviewStatus = 'removed';
        $this->save();
    }

    public function restoreByAdmin(): void
    {
        $this->reviewStatus = 'visible';
        $this->save();
    }

    /** "★★★★☆" for display. */
    public function stars(): string
    {
        return str_repeat('★', $this->reviewRating).str_repeat('☆', 5 - $this->reviewRating);
    }
}
