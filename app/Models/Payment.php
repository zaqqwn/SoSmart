<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Proof of a DuitNow transfer the system never sees.
 *
 * The platform does not verify payment — the seller does, against their own
 * banking app. This record exists so there is evidence an administrator can
 * adjudicate with, and so the order can advance.
 */
class Payment extends Model
{
    public $timestamps = false;

    /**
     * The receipt is the only thing the buyer supplies. There is deliberately
     * no amount column: the sum owed is quantity x agreed_price on the order,
     * and a buyer-entered figure would be an unverified claim that could
     * contradict it.
     */
    protected $fillable = [
        'receipt_path',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }

    /**
     * What the buyer should have transferred. Derived from the order rather
     * than stored, so the two can never disagree.
     */
    public function expectedAmount(): string
    {
        return $this->order->total();
    }

    /**
     * The seller confirms the money arrived.
     *
     * This is also what starts the work — there is no separate Start button,
     * because sellers begin the moment payment lands and would forget to press
     * one. Both writes happen in a transaction so an order can never be left
     * marked in progress against an unverified payment, or the reverse.
     */
    public function verify(): void
    {
        DB::transaction(function () {
            $this->status      = 'verified';
            $this->verified_at = now();
            $this->save();

            if ($this->order->canTransitionTo('in_progress')) {
                $this->order->startWork();
            }
        });
    }

    /**
     * The transfer did not arrive, or the amount was wrong. The buyer uploads
     * again, overwriting this row — the unique key on order_id means there is
     * only ever one payment record per order.
     */
    public function reject(): void
    {
        $this->status = 'rejected';
        $this->save();
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
