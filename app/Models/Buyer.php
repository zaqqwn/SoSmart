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

    protected $primaryKey = 'buyerID';

    public $incrementing = false;

    /** Matches the column default, so a buyer made in memory is active too. */
    protected $attributes = [
        'buyerActive' => true,
    ];

    protected $fillable = [
        'defaultLocation',
        'deliveryNotes',
        'buyerActive',
    ];

    protected function casts(): array
    {
        return [
            'buyerActive' => 'boolean',
        ];
    }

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
        return $this->belongsTo(Student::class, 'buyerID', 'studentID');
    }

    /**
     * Convenience hop straight to the User. Valid because the identifier is
     * the same value at every level of the hierarchy — users.id, then
     * students.studentID, then buyers.buyerID. Saves a redundant join when
     * all that is wanted is a name or an email.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyerID', 'userID');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'buyerID', 'buyerID');
    }

    public function urgentRequests(): HasMany
    {
        return $this->hasMany(UrgentRequest::class, 'buyerID', 'buyerID');
    }
}
