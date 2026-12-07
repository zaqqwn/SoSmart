<?php

namespace App\Enums;

/**
 * The only eight moments an order can be in.
 *
 * The database stores two separate facts: orders.status and payments.status.
 * "accepted" alone hides three different moments (not paid yet, receipt
 * waiting to be checked, receipt rejected), so every order screen used to
 * rebuild the moment from both columns. Order::step() now does that once, and
 * each moment knows whose move it is and which light it sits on.
 *
 * The words each viewer sees for a step live in lang/en/order-steps.php,
 * keyed by the step's value. Adding a moment means editing this enum,
 * Order::step() and that file.
 */
enum OrderStep: string
{
    case Placed          = 'placed';
    case AwaitingPayment = 'awaiting_payment';
    case ReceiptToCheck  = 'receipt_to_check';
    case ReceiptRejected = 'receipt_rejected';
    case InProgress      = 'in_progress';
    case Delivered       = 'delivered';
    case Completed       = 'completed';
    case Cancelled       = 'cancelled';

    /** 'buyer', 'seller', or null once nobody has a move left. */
    public function whoseMove(): ?string
    {
        return match ($this) {
            self::Placed, self::ReceiptToCheck, self::InProgress          => 'seller',
            self::AwaitingPayment, self::ReceiptRejected, self::Delivered => 'buyer',
            self::Completed, self::Cancelled                              => null,
        };
    }

    /**
     * Which of the five lights (Placed, Accepted, Paid, Delivered, Done) the
     * order has reached, 1 to 5. Null for a cancelled order: its string is dark.
     */
    public function light(): ?int
    {
        return match ($this) {
            self::Placed                                                       => 1,
            self::AwaitingPayment, self::ReceiptToCheck, self::ReceiptRejected => 2,
            self::InProgress                                                   => 3,
            self::Delivered                                                    => 4,
            self::Completed                                                    => 5,
            self::Cancelled                                                    => null,
        };
    }

    /** The words under the lights, "Step 2 of 5 · Accepted". */
    public function lightLabel(): string
    {
        return match ($this->light()) {
            1       => 'Placed',
            2       => 'Accepted',
            3       => 'Paid, in progress',
            4       => 'Delivered',
            5       => 'Completed',
            default => 'Cancelled',
        };
    }
}
