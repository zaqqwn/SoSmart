<?php

namespace App\Http\Controllers;

use App\Enums\UrgentRequestStatus;
use App\Models\Seller;
use App\Models\UrgentRequest;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The matching seller's side of an urgent request:
 *
 *   UC23 View Available Request - index()
 *   UC24 Accept Request         - accept()  (first seller to accept wins)
 */
class AvailableUrgentRequestController extends Controller
{
    private const PER_PAGE = 10;

    // --- ACTIVE REQUESTS THIS SELLER CAN ACCEPT ---
    public function index(Request $request): View
    {
        $seller = $this->sellerOrFail($request);

        $urgentRequests = UrgentRequest::matchingSeller($seller)
            ->withStatus(UrgentRequestStatus::Active)
            ->with(['category', 'buyer.user'])
            ->orderBy('urgentReqExpiresAt')
            ->paginate(self::PER_PAGE);

        return view('urgent-requests.available', [
            'urgentRequests' => $urgentRequests,
            'seller'     => $seller,
        ]);
    }

    // --- TAKE THE JOB AT THE BUYER'S PRICE ---
    public function accept(Request $request, int $urgentRequest): RedirectResponse
    {
        $seller = $this->sellerOrFail($request);

        // Only the seller's own request (and an unknown id) is a 404. Whether
        // this seller still matches, and whether the request is still open,
        // is decided by acceptBy() under the lock and explained in a message:
        // the seller may have had the feed open since before a change.
        $urgentRequest = UrgentRequest::query()
            ->where('buyerID', '!=', $seller->sellerID)
            ->findOrFail($urgentRequest);

        try {
            $order = $urgentRequest->acceptBy($seller);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('urgent-requests.available')
                ->with('problem', $exception->getMessage());
        }

        // The buyer sees "Accepted" on their request page, linked to this order,
        // and hears it on Telegram.
        app(TelegramAlerts::class)->urgentRequestAccepted($order);

        return redirect()
            ->route('selling.orders.show', $order)
            ->with('status', 'Request accepted. Wait for the buyer to pay RM'.$order->agreedPrice.'.');
    }

    // --- SELLER SUBTYPE REQUIRED ---
    private function sellerOrFail(Request $request): Seller
    {
        $seller = $request->user()->student?->seller;
        abort_if($seller === null, 403, 'Set up your seller profile before accepting urgent requests.');

        return $seller;
    }
}
