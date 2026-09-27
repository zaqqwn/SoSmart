<?php

namespace App\Http\Controllers;

use App\Models\BroadcastResponse;
use App\Models\Student;
use App\Notifications\BroadcastOfferAccepted;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** UC16 Accept Broadcast Response — the buyer chooses one sealed offer. */
class BroadcastAcceptanceController extends Controller
{
    // --- ACCEPT ONE OFFER AND CREATE ITS ORDER ---
    public function store(Request $request, int $broadcast, int $response): RedirectResponse
    {
        $buyer = $this->studentOrFail($request)->buyer;
        abort_if($buyer === null, 404);

        // Both records are reached through the signed-in buyer's request.
        // Another buyer therefore receives 404 rather than confirmation that
        // either identifier exists.
        $broadcast = $buyer->broadcasts()->findOrFail($broadcast);
        $response = $broadcast->responses()->findOrFail($response);

        try {
            $order = DB::transaction(function () use ($response) {
                // A broadcast offer is the agreed total for the described job,
                // so its order has one unit. Request fields cannot alter the
                // seller, price, quantity, source or initial status.
                $order = $response->accept();

                $response->load(['seller.user', 'broadcast.category', 'broadcast.buyer.user']);
                $response->seller->user->notify(new BroadcastOfferAccepted($response, $order));

                return $order;
            });
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('broadcasts.show', $broadcast)
                ->with('problem', $exception->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with(
                'status',
                'Offer accepted. Your order is ready for payment to '.$response->seller->user->name.'.'
            );
    }

    // --- STUDENT BUYERS ONLY ---
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;
        abort_if($student === null, 403, 'Only student buyers can accept broadcast offers.');

        return $student;
    }
}
