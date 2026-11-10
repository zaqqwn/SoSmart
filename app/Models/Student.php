<?php

namespace App\Models;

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
    protected $primaryKey = 'student_id';

    public $incrementing = false;

    /**
     * `student_id` is deliberately not fillable. Rows are created through the
     * parent relation ($user->student()->create([...])), which sets the key
     * from the User itself and removes any chance of attaching a student
     * record to somebody else's account.
     */
    protected $fillable = [
        'matric_no',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The superclass row. Both keys are stated: the local key on this model is
     * `student_id`, and it points at `users.id`.
     */
    public function user(): BelongsTo
    {
        //                              related      foreign key    owner key
        return $this->belongsTo(User::class, 'student_id', 'id');
    }

    public function buyer(): HasOne
    {
        return $this->hasOne(Buyer::class, 'buyer_id', 'student_id');
    }

    public function seller(): HasOne
    {
        return $this->hasOne(Seller::class, 'seller_id', 'student_id');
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
        return $this->buyer()->firstOrCreate([]);
    }

    /**
     * This student acting as a Seller, creating the role row if it is missing.
     *
     * The row appears on the FIRST seller action, whichever that is. In
     * practice it is uploading a DuitNow QR (UC03 Edit Profile), because a listing cannot
     * be published until the seller can be paid — and qr_code_path is a column
     * on sellers, so the row has to exist before the QR can be stored.
     * Any later seller action would create it just the same.
     *
     * is_available defaults to true at the database level, so a new seller
     * starts out accepting emergency broadcasts.
     */
    public function asSeller(): Seller
    {
        return $this->seller()->firstOrCreate([]);
    }
}
