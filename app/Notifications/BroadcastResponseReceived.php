<?php

namespace App\Notifications;

use App\Models\BroadcastResponse;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Database delivery record for the buyer when a seller first offers help. */
class BroadcastResponseReceived extends Notification
{
    use Queueable;

    public function __construct(private readonly BroadcastResponse $response)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'broadcast_id'   => $this->response->broadcast_id,
            'response_id'    => $this->response->id,
            'seller_id'      => $this->response->seller_id,
            'seller_name'    => $this->response->seller->user->name,
            'category'       => $this->response->broadcast->category->name,
            'proposed_price' => $this->response->proposed_price,
            'message'        => $this->response->message
                ? Str::limit($this->response->message, 180)
                : null,
        ];
    }
}
