<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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

    protected $primaryKey = 'paymentID';

    /**
     * The receipt is the only thing the buyer supplies. There is deliberately
     * no amount column: the sum owed is quantity x agreedPrice on the order,
     * and a buyer-entered figure would be an unverified claim that could
     * contradict it.
     */
    protected $fillable = [
        'receiptPath',
    ];

    protected function casts(): array
    {
        return [
            'paymentVerifiedAt' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'orderID', 'orderID');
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
    public function verify(?string $receiptVersion = null): void
    {
        $this->reviewReceipt(true, $receiptVersion);
    }

    /**
     * The transfer did not arrive, or the amount was wrong. The buyer uploads
     * again, overwriting this row — the unique key on orderID means there is
     * only ever one payment record per order.
     */
    public function reject(?string $receiptVersion = null): void
    {
        $this->reviewReceipt(false, $receiptVersion);
    }

    // --- REVIEW THE LATEST RECEIPT ---
    private function reviewReceipt(bool $approve, ?string $receiptVersion): void
    {
        DB::transaction(function () use ($approve, $receiptVersion) {
            // Always lock the order first. Cancellation and receipt uploads
            // use the same lock, so they cannot slip between this check and save.
            $order = Order::whereKey($this->orderID)->lockForUpdate()->firstOrFail();
            $payment = $order->payment()->lockForUpdate()->firstOrFail();

            if ($order->orderStatus !== 'accepted' || ! $payment->isPending()) {
                throw new RuntimeException('Only a pending receipt on an accepted order can be reviewed.');
            }

            // A seller with an old tab must not approve a replacement they
            // have never seen. The fingerprint changes when the file changes.
            if ($receiptVersion !== null && ! hash_equals($payment->receiptVersion(), $receiptVersion)) {
                throw new RuntimeException('The receipt has changed. Reload this order and check the latest receipt.');
            }

            $payment->paymentStatus = $approve ? 'verified' : 'rejected';
            $payment->paymentVerifiedAt = $approve ? now() : null;
            $payment->save();

            if ($approve) {
                $order->startWork();
            }
        });

        $this->refresh();
    }

    public function receiptVersion(): string
    {
        return hash('sha256', $this->receiptPath);
    }

    /**
     * A receipt may only be swapped after the seller has rejected it.
     *
     * While it is pending the seller is still looking at it, and once verified
     * the money has arrived — replacing it in either state would let a buyer
     * substitute the evidence after the fact.
     */
    public function canBeReplaced(): bool
    {
        return $this->isRejected();
    }

    /**
     * Upload again after a rejection. `status` is not fillable, so it is set
     * here rather than mass assigned — a request can never post its own
     * payment status.
     */
    public function replaceReceipt(string $path): void
    {
        $this->receiptPath = $path;
        $this->paymentStatus = 'pending';
        $this->paymentVerifiedAt  = null;
        $this->save();
    }

    public function isPending(): bool
    {
        return $this->paymentStatus === 'pending';
    }

    public function isVerified(): bool
    {
        return $this->paymentStatus === 'verified';
    }

    public function isRejected(): bool
    {
        return $this->paymentStatus === 'rejected';
    }
}
