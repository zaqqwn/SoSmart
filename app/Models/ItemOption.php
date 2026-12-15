<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One seller-defined choice and price within an item. */
class ItemOption extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'itemOptionID';

    protected $fillable = ['optionName', 'optionPrice'];

    protected function casts(): array
    {
        return ['optionPrice' => 'decimal:2'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'itemID', 'itemID');
    }
}
