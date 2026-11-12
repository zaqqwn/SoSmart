<?php

namespace App\Http\Controllers;

use App\Models\UrgentRequest;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The matching seller's side of an urgent request:
 *
 *   UC19 View Available Request - index()
 *   UC20 Accept Request         - accept()  (first seller to accept wins)
 */
class AvailableUrgentRequestController extends Controller
{
    private const PER_PAGE = 10;

    // --- LIVE REQUESTS THIS SELLER CAN ACCEPT ---
    public function index(Request $request): View
    {
        $seller = $this->sellerOrFail($request);

        $urgentRequests = $this->matchingUrgentRequests($seller)
            ->live()
            ->with(['category', 'buyer.user'])
            ->orderBy('expires_at')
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

        // Own and non-matching requests are a 404, so a guessed identifier
        // gives nothing away. A matching request that has just been taken or
        // has expired is not hidden: this seller saw it a moment ago.
        $urgentRequest = $this->matchingUrgentRequests($seller)->findOrFail($urgentRequest);

        try {
            $order = $urgentRequest->acceptBy($seller);
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('urgent-requests.available')
                ->with('problem', $exception->getMessage());
        }

        // The buyer sees "Accepted" on their request page, linked to this order.
        return redirect()
            ->route('selling.orders.show', $order)
            ->with('status', 'Request accepted. Wait for the buyer to pay RM'.$order->agreed_price.'.');
    }

    // --- ONE TARGETING RULE FOR THE LIST AND THE ACCEPT BUTTON ---
    private function matchingUrgentRequests(Seller $seller): Builder
    {
        if (! $seller->is_available) {
            return UrgentRequest::whereRaw('1 = 0');
        }

        $categoryIds = $seller->listings()
            ->available()
            ->select('category_id');

        return UrgentRequest::query()
            ->where('buyer_id', '!=', $seller->seller_id)
            ->whereIn('category_id', $categoryIds);
    }

    // --- SELLER SUBTYPE REQUIRED ---
    private function sellerOrFail(Request $request): Seller
    {
        $seller = $request->user()->student?->seller;
        abort_if($seller === null, 403, 'Set up your seller profile before accepting urgent requests.');

        return $seller;
    }
}
