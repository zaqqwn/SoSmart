<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use App\Models\Seller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

/**
 * The matching seller's side of an emergency request:
 *
 *   UC20 View Available Request - index()
 *   UC21 Respond Request        - create(), store()  (one final offer)
 */
class BroadcastResponseController extends Controller
{
    private const PER_PAGE = 10;

    // --- LIVE REQUESTS THIS SELLER IS ELIGIBLE TO ANSWER ---
    public function index(Request $request): View
    {
        $seller = $this->sellerOrFail($request);

        $broadcasts = $seller->is_available
            ? $this->eligibleBroadcasts($seller)
                ->with([
                    'category',
                    'buyer.user',
                    'responses' => fn ($query) => $query->where('seller_id', $seller->seller_id),
                ])
                ->withCount('responses')
                ->orderBy('expires_at')
                ->paginate(self::PER_PAGE)
            : Broadcast::whereRaw('1 = 0')->paginate(self::PER_PAGE);

        return view('broadcasts.available', [
            'broadcasts' => $broadcasts,
            'seller'     => $seller,
        ]);
    }

    // --- SHORT OFFER FORM ---
    public function create(Request $request, int $broadcast): View
    {
        $seller = $this->sellerOrFail($request);
        $broadcast = $this->eligibleBroadcasts($seller)
            ->with(['category', 'buyer.user'])
            ->withCount('responses')
            ->findOrFail($broadcast);

        $response = $broadcast->responses()
            ->where('seller_id', $seller->seller_id)
            ->first();

        return view('broadcasts.respond', [
            'broadcast' => $broadcast,
            'response'  => $response,
        ]);
    }

    // --- PLACE ONE FINAL OFFER (offers cannot be changed once sent) ---
    public function store(Request $request, int $broadcast): RedirectResponse
    {
        $seller = $this->sellerOrFail($request);

        $validated = $request->validate(
            [
                'proposed_price' => ['required', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
                'message'        => ['nullable', 'string', 'max:500'],
            ],
            [
                'proposed_price.required' => 'Enter the price you can do this job for.',
                'proposed_price.decimal'  => 'Enter a valid price with no more than two decimal places.',
                'proposed_price.min'      => 'Your price must be at least RM0.01.',
                'proposed_price.max'      => 'Your price is too large.',
                'message.max'             => 'Keep your message under 500 characters.',
            ]
        );

        try {
            $response = DB::transaction(function () use ($seller, $broadcast, $validated) {
                // Lock the request before checking deadline and existing offer.
                // Two double-clicked submits then serialize instead of racing
                // to violate UNIQUE(broadcast_id, seller_id).
                $broadcast = $this->eligibleBroadcasts($seller)
                    ->lockForUpdate()
                    ->with(['buyer.user', 'category'])
                    ->findOrFail($broadcast);

                $alreadySent = BroadcastResponse::query()
                    ->where('broadcast_id', $broadcast->id)
                    ->where('seller_id', $seller->seller_id)
                    ->lockForUpdate()
                    ->exists();

                // One sealed offer per seller, and it is final: the buyer
                // compares prices that cannot move under them.
                if ($alreadySent) {
                    throw new RuntimeException('You have already sent an offer for this request. Offers cannot be changed once sent.');
                }

                // The buyer sees the new offer on their request page.
                return BroadcastResponse::place(
                    $broadcast,
                    $seller,
                    (string) $validated['proposed_price'],
                    $validated['message'] ?? null
                );
            });
        } catch (ModelNotFoundException $exception) {
            // An expired, closed, own or non-matching request must remain a
            // 404 even on POST. Do not turn a guessed identifier into a clue.
            throw $exception;
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('broadcasts.available')
                ->with('problem', $exception->getMessage());
        }

        return redirect()
            ->route('broadcasts.respond', $response->broadcast_id)
            ->with('status', 'Offer sent to the buyer.');
    }

    // --- ONE TARGETING RULE FOR FEED, FORM AND POST ---
    private function eligibleBroadcasts(Seller $seller): Builder
    {
        if (! $seller->is_available) {
            return Broadcast::whereRaw('1 = 0');
        }

        $categoryIds = $seller->listings()
            ->available()
            ->select('category_id');

        return Broadcast::query()
            ->live()
            ->where('buyer_id', '!=', $seller->seller_id)
            ->whereIn('category_id', $categoryIds);
    }

    // --- SELLER SUBTYPE REQUIRED ---
    private function sellerOrFail(Request $request): Seller
    {
        $seller = $request->user()->student?->seller;
        abort_if($seller === null, 403, 'Set up your seller profile before responding to emergency requests.');

        return $seller;
    }
}
