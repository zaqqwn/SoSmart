<?php

namespace App\Exceptions;

use App\Models\Listing;
use RuntimeException;

/**
 * UC10 Place Order: the listing itself refused the order.
 *
 * A separate class from a plain RuntimeException because it is a different
 * kind of failure from a wrong option choice: the buyer did nothing wrong in
 * the form, the listing changed. The controller shows it as a page message;
 * an option problem stays next to the option field.
 *
 * The reason is one of the Listing::REFUSED_* values, so tests and callers
 * can branch on it without parsing the wording.
 */
class ListingNotOrderable extends RuntimeException
{
    private const MESSAGES = [
        Listing::REFUSED_OWN                => 'This is your own listing, so you cannot order it.',
        Listing::REFUSED_WITHDRAWN          => 'That listing was withdrawn while you were ordering. Nothing has been charged.',
        Listing::REFUSED_SELLER_UNAVAILABLE => 'This seller is not currently accepting orders.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason]);
    }
}
