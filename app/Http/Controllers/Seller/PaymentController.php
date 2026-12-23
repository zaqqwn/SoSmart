<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** UC21 Verify Payment: only the seller on the order may review its payment receipt. */
class PaymentController extends Controller
{
    public function verify(Request $request, int $order): RedirectResponse
    {
        return $this->review($request, $order, true);
    }

    public function reject(Request $request, int $order): RedirectResponse
    {
        return $this->review($request, $order, false);
    }

    // --- ONE OWNERSHIP CHECK FOR BOTH ACTIONS ---
    private function review(Request $request, int $id, bool $approve): RedirectResponse
    {
        $student = $request->user()->student;
        abort_if($student === null, 403, 'Only student sellers review payments.');
        $seller = $student->seller;
        abort_if($seller === null, 404);
        $order = $seller->orders()->with('payment')->findOrFail($id);

        if ($order->payment === null) {
            return back()->with('problem', 'No receipt has been uploaded for this order.');
        }

        $validated = $request->validate([
            'receipt_version' => ['required', 'string', 'size:64'],
        ]);

        if (! Storage::disk('local')->exists($order->payment->receiptPath)) {
            return back()->with('problem', 'The receipt file is unavailable. Ask the buyer to contact you before confirming payment.');
        }

        try {
            if ($approve) {
                $order->payment->verify($validated['receipt_version']);
            } else {
                $order->payment->reject($validated['receipt_version']);
            }
        } catch (RuntimeException $e) {
            return back()->with('problem', 'This order or receipt changed while the page was open. Check the latest receipt below before reviewing it.');
        }

        $approve
            ? app(TelegramAlerts::class)->paymentVerified($order)
            : app(TelegramAlerts::class)->paymentRejected($order);

        return redirect()->route('selling.orders.show', $order)->with('status', $approve
            ? 'Payment verified. The order is now in progress; you can start the work.'
            : 'Receipt rejected. The buyer can upload a new receipt. The order remains accepted.');
    }
}
