<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One seller-defined choice and price within a listing. */
class ListingOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'price'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
