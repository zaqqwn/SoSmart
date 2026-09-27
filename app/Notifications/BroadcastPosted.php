<?php

namespace App\Notifications;

use App\Models\Broadcast;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** Database delivery record for one matching seller. UC05 will display it. */
class BroadcastPosted extends Notification
{
    use Queueable;

    public function __construct(private readonly Broadcast $broadcast)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'broadcast_id' => $this->broadcast->id,
            'category_id'  => $this->broadcast->category_id,
            'category'     => $this->broadcast->category->name,
            'description'  => $this->broadcast->description
                ? Str::limit($this->broadcast->description, 180)
                : null,
            'compensation' => $this->broadcast->compensation,
            'expires_at'   => $this->broadcast->expires_at->toIso8601String(),
        ];
    }
}
