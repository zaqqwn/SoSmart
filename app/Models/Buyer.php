<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A student who places orders. Overlaps with Seller by design — the same
 * person routinely has a row in both tables.
 */
class Buyer extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'buyer_id';

    public $incrementing = false;

    protected $fillable = [
        'default_delivery_location',
        'delivery_notes',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The Student this buyer role belongs to. This is the real foreign key.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'buyer_id', 'student_id');
    }

    /**
     * Convenience hop straight to the User. Valid because the identifier is
     * the same value at every level of the hierarchy — users.id, then
     * students.student_id, then buyers.buyer_id. Saves a redundant join when
     * all that is wanted is a name or an email.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id', 'id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyer_id', 'buyer_id');
    }

    public function urgentRequests(): HasMany
    {
        return $this->hasMany(UrgentRequest::class, 'buyer_id', 'buyer_id');
    }
}
