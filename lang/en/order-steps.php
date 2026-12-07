<?php

/*
|--------------------------------------------------------------------------
| What each viewer reads about an order, per step (App\Enums\OrderStep)
|--------------------------------------------------------------------------
| word  - the big word at the top of the order page (partials/order-head)
| row   - the line on an order-list row (partials/order-turn); '' prints nothing
| panel - the "next step" panel on the order page
|
| When it is the viewer's move, the views add "Your move:" before the row
| and "Your move." before the panel, so the sentences here never say it.
|
| Filled in by Order::stepWords(): :buyer, :seller (full names),
| :seller_first (first name only), :total, and :review on a completed order.
*/

return [

    'buyer' => [
        'placed' => [
            'word'  => 'Waiting for :seller_first',
            'row'   => '',
            'panel' => 'Waiting for :seller to accept. You will be able to pay once they do.',
        ],
        'awaiting_payment' => [
            'word'  => 'Pay :seller_first',
            'row'   => 'pay :total and upload the receipt.',
            'panel' => ':seller accepted your order. Pay :total by DuitNow QR and upload the receipt so they can start.',
        ],
        'receipt_to_check' => [
            'word'  => 'Receipt sent',
            'row'   => 'Waiting for :seller to check your receipt.',
            'panel' => 'Your receipt is with :seller. The work starts as soon as they confirm the transfer arrived.',
        ],
        'receipt_rejected' => [
            'word'  => 'Upload a new receipt',
            'row'   => 'upload a new receipt.',
            'panel' => ':seller could not match your receipt to a transfer. Check the amount and upload it again.',
        ],
        'in_progress' => [
            'word'  => 'In progress',
            'row'   => ':seller is working on it.',
            'panel' => 'Your payment was verified and :seller is working on it now.',
        ],
        'delivered' => [
            'word'  => 'Delivered to you',
            'row'   => 'confirm you received it.',
            'panel' => ':seller marked this delivered. Confirm you received it. The order is completed when you confirm receipt.',
        ],
        'completed' => [
            'word'  => 'Completed',
            'row'   => '',
            'panel' => 'This order is complete. :review',
        ],
        'cancelled' => [
            'word'  => 'Cancelled',
            'row'   => '',
            'panel' => 'This order was cancelled before payment was verified.',
        ],

        'review_submitted' => 'Your review has been submitted.',
        'review_invite'    => 'Share your experience to help other students choose.',
    ],

    'seller' => [
        'placed' => [
            'word'  => 'New order',
            'row'   => 'accept or decline this order.',
            'panel' => ':buyer wants this. Accept it and they can pay you :total, or decline if you cannot do it.',
        ],
        'awaiting_payment' => [
            'word'  => 'Waiting for payment',
            'row'   => 'Waiting for :buyer to pay.',
            'panel' => 'Waiting for :buyer to pay and upload their receipt. You will be asked to check it before the work starts.',
        ],
        'receipt_to_check' => [
            'word'  => 'Check the receipt',
            'row'   => 'check the payment receipt.',
            'panel' => 'A receipt is ready. Check that :total reached your bank account, then verify the payment below.',
        ],
        'receipt_rejected' => [
            'word'  => 'Waiting for payment',
            'row'   => 'Waiting for :buyer to upload a new receipt.',
            'panel' => 'You rejected the receipt. Waiting for :buyer to upload a replacement.',
        ],
        'in_progress' => [
            'word'  => 'Do the job',
            'row'   => 'do the job, then mark it delivered.',
            'panel' => 'Payment is verified, so the money is with you. Do the job, then mark it delivered.',
        ],
        'delivered' => [
            'word'  => 'Delivered',
            'row'   => 'Waiting for :buyer to confirm they received it.',
            'panel' => 'Waiting for :buyer to confirm they received it. The order is completed when the buyer confirms receipt.',
        ],
        'completed' => [
            'word'  => 'Completed',
            'row'   => '',
            'panel' => 'Finished and confirmed by :buyer.',
        ],
        'cancelled' => [
            'word'  => 'Cancelled',
            'row'   => '',
            'panel' => 'This order was cancelled. Nothing further will happen to it.',
        ],
    ],

];
