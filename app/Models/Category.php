<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Classifies items and routes urgent requests.
 *
 * `type` records service versus product here rather than on each item,
 * because that is the level at which it is actually true — classify Printing
 * once and every item beneath it inherits the classification.
 */
class Category extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'categoryID';

    protected $fillable = [
        'categoryName',
        'categorySlug',
        'categoryIcon',
        'categoryType',
    ];

    /**
     * Aggregation, not composition: deleting a category is refused while it
     * still holds items, rather than taking them with it. Seller-deleted
     * items count too — their rows (and the RESTRICT foreign key) remain.
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'categoryID', 'categoryID')->withTrashed();
    }

    public function urgentRequests(): HasMany
    {
        return $this->hasMany(UrgentRequest::class, 'categoryID', 'categoryID');
    }

    public function scopeServices(Builder $query): Builder
    {
        return $query->where('categoryType', 'service');
    }

    public function scopeProducts(Builder $query): Builder
    {
        return $query->where('categoryType', 'product');
    }

    public function isService(): bool
    {
        return $this->categoryType === 'service';
    }

    /** Slug rather than id in URLs, so links survive a rename. */
    public function getRouteKeyName(): string
    {
        return 'categorySlug';
    }
}
