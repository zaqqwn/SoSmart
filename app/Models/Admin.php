<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Staff account. Disjoint from Student — an administrator branches from User
 * directly and can never hold a buyer or seller role.
 */
class Admin extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'adminID';

    public $incrementing = false;

    protected $fillable = [
        'staffID',
    ];

    /**
     * The superclass row.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adminID', 'userID');
    }
}
