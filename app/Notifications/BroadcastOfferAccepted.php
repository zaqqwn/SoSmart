<?php

namespace App\Notifications;

use App\Models\BroadcastResponse;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Database delivery record telling the winning seller they have the job. */
class BroadcastOfferAccepted extends Notification
{
    use Queueable;

    public function __construct(
        private readonly BroadcastResponse $response,
        private readonly Order $order
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'broadcast_id' => $this->response->broadcast_id,
            'response_id'  => $this->response->id,
            'order_id'     => $this->order->id,
            'buyer_id'     => $this->order->buyer_id,
            'buyer_name'   => $this->response->broadcast->buyer->user->name,
            'category'     => $this->response->broadcast->category->name,
            'agreed_price' => $this->order->agreed_price,
        ];
    }
}
