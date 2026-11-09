<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Rules\PushEndpoint;
use App\Rules\PushKey;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PushSubscriptionController extends Controller
{
    public function status(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);
        $subscription = $request->user()->pushSubscriptions()
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->first();

        $response = response()->json(['enabled' => $subscription !== null])->header('Cache-Control', 'no-store');
        if ($subscription) {
            $response->cookie('push_subscription_id', (string) $subscription->id, 525600,
                '/', null, $request->isSecure(), true, false, 'lax');
        }

        return $response;
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(config('webpush.vapid.publicKey') && config('webpush.vapid.privateKey')
            && config('webpush.vapid.subject'), 503, 'Phone notifications are not configured yet.');

        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048', new PushEndpoint],
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'string', 'max:100', new PushKey(65)],
            'keys.auth' => ['required', 'string', 'max:30', new PushKey(16)],
        ]);

        try {
            $subscription = DB::transaction(function () use ($request, $data) {
                $subscription = PushSubscription::where('endpoint_hash', hash('sha256', $data['endpoint']))
                    ->lockForUpdate()->first();
                abort_if($subscription && (int) $subscription->user_id !== (int) $request->user()->id,
                    409, 'This browser subscription belongs to another account. Enable again to replace it.');

                $values = ['endpoint' => $data['endpoint'], 'public_key' => $data['keys']['p256dh'],
                    'auth_token' => $data['keys']['auth']];
                if ($subscription) {
                    $subscription->update($values);
                } else {
                    $subscription = $request->user()->pushSubscriptions()->create($values);
                }

                return $subscription;
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'This subscription changed in another tab. Reload and enable again.');
        }

        // Encrypted by Laravel's cookie middleware. Persists across session expiry
        // so signing out can detach this browser without affecting other devices.
        return response()->json(['enabled' => true])->cookie(
            'push_subscription_id', (string) $subscription->id, 525600, '/', null,
            $request->isSecure(), true, false, 'lax'
        );
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2048']]);
        $request->user()->pushSubscriptions()
            ->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['enabled' => false])->withoutCookie('push_subscription_id');
    }
}
