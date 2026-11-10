<?php

namespace App\Http\Controllers;

use App\Models\BroadcastResponse;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** UC14 Accept Response — the buyer chooses one sealed offer; the others are declined automatically. */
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
                // The winning seller sees the new order in Incoming orders.
                return $response->accept();
            });
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('broadcasts.show', $broadcast)
                ->with('problem', $exception->getMessage());
        }

        $response->load('seller.user');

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
