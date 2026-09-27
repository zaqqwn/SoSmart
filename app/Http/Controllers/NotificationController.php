<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Notifications\BroadcastOfferAccepted;
use App\Notifications\BroadcastPosted;
use App\Notifications\BroadcastResponseReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * UC05 View Notifications.
 *
 * Notifications are more than the action counts in the navigation bar. An
 * action count asks "what work is waiting now?" while this inbox preserves
 * events the student has already read, such as an accepted broadcast offer.
 */
class NotificationController extends Controller
{
    private const PER_PAGE = 12;

    // --- THIS USER'S INBOX ---
    public function index(Request $request): View
    {
        $filter = $request->query('filter', 'unread');

        if (! is_string($filter) || ! in_array($filter, ['unread', 'all'], true)) {
            $filter = 'unread';
        }

        $user = $request->user();
        $notifications = $user->notifications()
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->latest('created_at')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $notifications->getCollection()->transform(function (DatabaseNotification $notification) {
            return [
                'record'  => $notification,
                'display' => $this->displayDetails($notification),
            ];
        });

        return view('notifications.index', [
            'notifications' => $notifications,
            'filter'        => $filter,
            'unreadCount'   => $user->unreadNotifications()->count(),
            'allCount'      => $user->notifications()->count(),
        ]);
    }

    // --- MARK ONE READ, THEN OPEN ITS CURRENT DESTINATION ---
    public function open(Request $request, string $notification): RedirectResponse
    {
        // Loading through the signed-in user's relationship is the ownership
        // check. A valid notification UUID owned by somebody else is a 404.
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return redirect()->to($this->destination($request, $notification));
    }

    // --- CLEAR THE UNREAD INBOX ---
    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()
            ->route('notifications.index', ['filter' => 'all'])
            ->with('status', 'All notifications marked as read.');
    }

    // --- WORDING SHOWN IN THE INBOX ---
    private function displayDetails(DatabaseNotification $notification): array
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return match ($notification->type) {
            BroadcastPosted::class => [
                'kind'   => 'broadcast',
                'title'  => 'New emergency '.$this->text($data, 'category', 'service').' request',
                'body'   => $this->broadcastPostedBody($data),
                'action' => 'View request',
            ],
            BroadcastResponseReceived::class => [
                'kind'   => 'response',
                'title'  => $this->text($data, 'seller_name', 'A seller').' responded to your broadcast',
                'body'   => 'Offer for '.$this->text($data, 'category', 'your request').': '
                    .$this->money($data, 'proposed_price').'.',
                'action' => 'Compare offers',
            ],
            BroadcastOfferAccepted::class => [
                'kind'   => 'accepted',
                'title'  => 'Your broadcast offer was accepted',
                'body'   => $this->text($data, 'buyer_name', 'The buyer').' accepted your '
                    .$this->text($data, 'category', 'service').' offer at '
                    .$this->money($data, 'agreed_price').'.',
                'action' => 'View incoming order',
            ],
            default => [
                'kind'   => 'general',
                'title'  => 'Marketplace notification',
                'body'   => 'This notification is no longer linked to an available action.',
                'action' => 'Mark as read',
            ],
        };
    }

    private function broadcastPostedBody(array $data): string
    {
        $description = $this->text($data, 'description', 'A buyer needs help on campus.');
        $compensation = $data['compensation'] ?? null;

        if (is_numeric($compensation)) {
            return $description.' Suggested amount: RM'.number_format((float) $compensation, 2).'.';
        }

        return $description.' The price is open to your offer.';
    }

    // --- SAFE, SERVER-CHOSEN DESTINATIONS ---
    private function destination(Request $request, DatabaseNotification $notification): string
    {
        $data = is_array($notification->data) ? $notification->data : [];
        $user = $request->user();

        if ($notification->type === BroadcastPosted::class) {
            $seller = $user->student?->seller;
            $broadcastId = $this->positiveInteger($data, 'broadcast_id');
            $broadcast = $broadcastId === null
                ? null
                : Broadcast::query()->live()->find($broadcastId);

            $canRespond = $seller?->is_available
                && $broadcast !== null
                && (int) $broadcast->buyer_id !== (int) $seller->seller_id
                && $seller->listings()
                    ->available()
                    ->where('category_id', $broadcast->category_id)
                    ->exists();

            return $canRespond
                ? route('broadcasts.respond', $broadcast)
                : route('broadcasts.available');
        }

        if ($notification->type === BroadcastResponseReceived::class) {
            $buyer = $user->student?->buyer;
            $broadcastId = $this->positiveInteger($data, 'broadcast_id');

            if ($buyer !== null && $broadcastId !== null
                && $buyer->broadcasts()->whereKey($broadcastId)->exists()) {
                return route('broadcasts.show', $broadcastId);
            }
        }

        if ($notification->type === BroadcastOfferAccepted::class) {
            $seller = $user->student?->seller;
            $orderId = $this->positiveInteger($data, 'order_id');

            if ($seller !== null && $orderId !== null
                && $seller->orders()->whereKey($orderId)->exists()) {
                return route('selling.orders.show', $orderId);
            }
        }

        // No URL from notification data is ever followed. Unknown or stale
        // records simply return to the inbox after being marked as read.
        return route('notifications.index', ['filter' => 'all']);
    }

    private function text(array $data, string $key, string $fallback): string
    {
        $value = $data[$key] ?? null;

        return is_string($value) && trim($value) !== ''
            ? Str::limit(trim($value), 180)
            : $fallback;
    }

    private function money(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        return is_numeric($value) ? 'RM'.number_format((float) $value, 2) : 'the agreed price';
    }

    private function positiveInteger(array $data, string $key): ?int
    {
        $value = filter_var($data[$key] ?? null, FILTER_VALIDATE_INT);

        return $value !== false && $value > 0 ? $value : null;
    }
}
