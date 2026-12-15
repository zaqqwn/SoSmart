<?php

namespace App\Exceptions;

use App\Models\Item;
use RuntimeException;

/**
 * UC10 Place Order: the item itself refused the order.
 *
 * A separate class from a plain RuntimeException because it is a different
 * kind of failure from a wrong option choice: the buyer did nothing wrong in
 * the form, the item changed. The controller shows it as a page message;
 * an option problem stays next to the option field.
 *
 * The reason is one of the Item::REFUSED_* values, so tests and callers
 * can branch on it without parsing the wording.
 */
class ItemNotOrderable extends RuntimeException
{
    private const MESSAGES = [
        Item::REFUSED_OWN                => 'This is your own item, so you cannot order it.',
        Item::REFUSED_WITHDRAWN          => 'That item was withdrawn while you were ordering. Nothing has been charged.',
        Item::REFUSED_SELLER_UNAVAILABLE => 'This seller is not currently accepting orders.',
        Item::REFUSED_BUYER_INACTIVE     => 'Your account is no longer active, so this order was not placed.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason]);
    }
}
