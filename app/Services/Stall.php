<?php

namespace App\Services;

use App\Models\Listing;

/**
 * What the public pages show of the market.
 *
 * The landing page's stall (partials/stall) shows the newest real listings
 * as price tags; it and Log in / Register also print "11 listings from 4
 * sellers, open now". The queries live here instead of in three controllers.
 *
 * Only the title, price, unit and category leave the database: no seller
 * names, because a visitor has not signed in as a UiTM student yet.
 */
class Stall
{
    /**
     * The newest tags for the stall, plus the counts.
     *
     * @return array{tags: \Illuminate\Support\Collection, listingCount: int, sellerCount: int}
     */
    public static function snapshot(int $tags): array
    {
        return [
            'tags' => Listing::available()
                ->with('category')
                ->withCount('options')
                ->latest('id')
                ->take($tags)
                ->get(),
        ] + self::counts();
    }

    /**
     * Only the counts: Log in and Register have no stall (1 December 2026).
     *
     * @return array{listingCount: int, sellerCount: int}
     */
    public static function counts(): array
    {
        $available = Listing::available();

        return [
            'listingCount' => (clone $available)->count(),
            'sellerCount'  => (clone $available)->distinct()->count('seller_id'),
        ];
    }
}
