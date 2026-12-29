<?php

namespace App\Models;

use App\Enums\UrgentRequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Intermediate subclass of User.
 *
 * Every student may act as a Buyer, a Seller, or both at once — the two are
 * overlapping subtypes reached from here, never from User directly.
 */
class Student extends Model
{
    public $timestamps = false;

    /**
     * The primary key is also the foreign key to users. It is not generated
     * here — it is copied from the parent row — so auto-incrementing is off.
     */
    protected $primaryKey = 'studentID';

    public $incrementing = false;

    /**
     * `studentID` is deliberately not fillable. Rows are created through the
     * parent relation ($user->student()->create([...])), which sets the key
     * from the User itself and removes any chance of attaching a student
     * record to somebody else's account.
     */
    protected $fillable = [
        'matricNo',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The superclass row. Both keys are stated: the local key on this model is
     * `studentID`, and it points at `users.id`.
     */
    public function user(): BelongsTo
    {
        //                              related      foreign key    owner key
        return $this->belongsTo(User::class, 'studentID', 'userID');
    }

    public function buyer(): HasOne
    {
        return $this->hasOne(Buyer::class, 'buyerID', 'studentID');
    }

    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class, 'sellerID', 'studentID');
    }

    /*
    |--------------------------------------------------------------------------
    | Overlapping membership
    |--------------------------------------------------------------------------
    | A student is a Buyer or a Seller because a row exists, not because a
    | column says so. These are the membership tests.
    */

    public function isBuyer(): bool
    {
        return $this->buyer()->exists();
    }

    public function isSeller(): bool
    {
        return $this->seller()->exists();
    }

    /**
     * This student acting as a Buyer, creating the role row if it is missing.
     *
     * Registration already creates it, so this is normally a plain read. It
     * exists so that a student who somehow has no buyers row — an account
     * created by a seeder, a fixture, or a future import — acquires one the
     * moment they first act as a buyer, rather than hitting an error.
     *
     * Deliberately called only from actions that WRITE. Creating a row as a
     * side effect of viewing a page would mean a GET request changing the
     * database.
     */
    public function asBuyer(): Buyer
    {
        $buyer = $this->buyer()->firstOrCreate([]);
        $this->setRelation('buyer', $buyer);

        return $buyer;
    }

    /**
     * This student acting as a Seller, creating the role row if it is missing.
     *
     * The row appears on the FIRST seller action, whichever that is. In
     * practice it is uploading a DuitNow QR (UC06 Upload DuitNow QR), because an item cannot
     * be published until the seller can be paid — and qrCodePath is a column
     * on sellers, so the row has to exist before the QR can be stored.
     * Any later seller action would create it just the same.
     *
     * isAvailable defaults to true at the database level, so a new seller
     * starts out accepting urgent requests.
     */
    public function asSeller(): Seller
    {
        $seller = $this->seller()->firstOrCreate([]);
        $this->setRelation('seller', $seller);

        return $seller;
    }

    /*
    |--------------------------------------------------------------------------
    | Switching roles (19 December 2026)
    |--------------------------------------------------------------------------
    | A student is always a buyer, a seller or both ({overlapping, complete}),
    | chosen at registration and switchable on the profile. Turning a role off
    | keeps its row, because past orders and reviews point at it; the flag only
    | stops new activity. Two rules guard every switch-off: one role must stay
    | on, and nobody walks away from an unfinished order.
    */

    /** The buyer row, if this student currently buys. */
    public function activeBuyer(): ?Buyer
    {
        $buyer = $this->buyer;

        return $buyer !== null && $buyer->buyerActive ? $buyer : null;
    }

    /** The seller row, if this student currently sells (QR on file). */
    public function activeSeller(): ?Seller
    {
        $seller = $this->seller;

        return $seller !== null && $seller->sellerActive && $seller->qrCodePath !== null ? $seller : null;
    }

    /** Has at least one usable role. EnsureStudentIsSetUp checks this. */
    public function hasActiveRole(): bool
    {
        return $this->activeBuyer() !== null || $this->activeSeller() !== null;
    }

    /** Why buying cannot be turned off now, or null when it can. */
    public function stopBuyingBlockReason(): ?string
    {
        if ($this->activeSeller() === null) {
            return 'You need to keep buying or selling on.';
        }

        if (Order::where('buyerID', $this->studentID)->open()->exists()) {
            return 'Finish your open orders as a buyer first.';
        }

        if (UrgentRequest::where('buyerID', $this->studentID)->withStatus(UrgentRequestStatus::Active)->exists()) {
            return 'Wait for your urgent request to end first.';
        }

        return null;
    }

    /** Why selling cannot be turned off now, or null when it can. */
    public function stopSellingBlockReason(): ?string
    {
        if ($this->activeBuyer() === null) {
            return 'You need to keep buying or selling on.';
        }

        if (Order::where('sellerID', $this->studentID)->open()->exists()) {
            return 'Finish your open orders as a seller first.';
        }

        return null;
    }

    public function startBuying(): Buyer
    {
        $buyer = $this->asBuyer();
        $buyer->update(['buyerActive' => true]);

        // A loaded relation would still say "no buyer" for the rest of this request.
        $this->setRelation('buyer', $buyer);

        return $buyer;
    }

    public function stopBuying(): void
    {
        $this->buyer?->update(['buyerActive' => false]);
    }

    /** Only a seller with a QR on file can sell; the caller checks that. */
    public function startSelling(): void
    {
        $this->seller?->update(['sellerActive' => true]);
    }

    public function stopSelling(): void
    {
        $this->seller?->update(['sellerActive' => false]);
    }
}
