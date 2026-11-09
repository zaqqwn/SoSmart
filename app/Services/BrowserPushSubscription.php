<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class BrowserPushSubscription
{
    public static function detach(Request $request): void
    {
        $id = $request->cookie('push_subscription_id');
        if (is_string($id) && ctype_digit($id)) {
            $request->user()?->pushSubscriptions()->whereKey($id)->delete();
        }
        Cookie::queue(Cookie::forget('push_subscription_id'));
    }
}
