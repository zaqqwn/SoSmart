<?php

namespace App\Services;

use App\Models\Item;

/**
 * What the public pages show of the market.
 *
 * The landing page's stall (partials/stall) shows the newest real items
 * as price tags; it and Log in / Register also print "11 items from 4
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
     * @return array{tags: \Illuminate\Support\Collection, itemCount: int, sellerCount: int}
     */
    public static function snapshot(int $tags): array
    {
        return [
            'tags' => Item::available()
                ->with('category')
                ->withCount('options')
                ->latest('itemID')
                ->take($tags)
                ->get(),
        ] + self::counts();
    }

    /**
     * Only the counts: Log in and Register have no stall (1 December 2026).
     *
     * @return array{itemCount: int, sellerCount: int}
     */
    public static function counts(): array
    {
        $available = Item::available();

        return [
            'itemCount' => (clone $available)->count(),
            'sellerCount'  => (clone $available)->distinct()->count('sellerID'),
        ];
    }
}
