<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Classifies listings and routes urgent requests.
 *
 * `type` records service versus product here rather than on each listing,
 * because that is the level at which it is actually true — classify Printing
 * once and every listing beneath it inherits the classification.
 */
class Category extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'type',
    ];

    /**
     * Aggregation, not composition: deleting a category is refused while it
     * still holds listings, rather than taking them with it. Seller-deleted
     * listings count too — their rows (and the RESTRICT foreign key) remain.
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'category_id', 'id')->withTrashed();
    }

    public function urgentRequests(): HasMany
    {
        return $this->hasMany(UrgentRequest::class, 'category_id', 'id');
    }

    public function scopeServices(Builder $query): Builder
    {
        return $query->where('type', 'service');
    }

    public function scopeProducts(Builder $query): Builder
    {
        return $query->where('type', 'product');
    }

    public function isService(): bool
    {
        return $this->type === 'service';
    }

    /** Slug rather than id in URLs, so links survive a rename. */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
