<?php

namespace App\Enums;

/**
 * The only four statuses an urgent request can show.
 *
 * The database stores three of them (urgent_requests.urgentReqStatus) and two
 * more facts decide the rest: the deadline, and whether the order that followed
 * was cancelled. UrgentRequest::effectiveStatus() combines them for one request
 * and UrgentRequest::withStatus() does the same in SQL for lists and counts.
 *
 * The cases are in the order the filter tabs show them. Adding a status means
 * editing this enum and those two methods, plus its colour in the stylesheets.
 */
enum UrgentRequestStatus: string
{
    case Active    = 'active';
    case Accepted  = 'accepted';
    case Cancelled = 'cancelled';
    case Expired   = 'expired';

    /** The one word everybody sees: buyer, seller and administrator. */
    public function label(): string
    {
        return match ($this) {
            self::Active    => 'Active',
            self::Accepted  => 'Accepted',
            self::Cancelled => 'Cancelled',
            self::Expired   => 'Expired',
        };
    }

    /**
     * The values a filter tab may send: "all" and every status.
     *
     * @return array<int, string>
     */
    public static function filters(): array
    {
        return ['all', ...array_column(self::cases(), 'value')];
    }
}
