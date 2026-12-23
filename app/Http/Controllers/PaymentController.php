<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Student;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * UC13 Make Payment - create(), store()  (the buyer's side)
 * UC08 View Receipt - receipt()
 *
 * The platform never touches the money. The buyer scans the seller's DuitNow
 * QR in their own banking app and uploads the receipt as evidence; the seller
 * confirms it against their own account (UC21 Verify Payment). This
 * controller only stores the evidence and the claim.
 */
class PaymentController extends Controller
{
    /** Receipts are phone screenshots, which are larger than a QR image. */
    private const MAX_RECEIPT_KILOBYTES = 4096;

    /**
     * Receipts live on the `local` disk, rooted at storage/app/private, NOT on
     * the public disk used for QR codes and item photos. A receipt shows a
     * real bank transfer, so it must not be reachable by anyone who guesses or
     * is passed a url. It is served only by receipt() below.
     */
    private const DISK = 'local';

    // --- THE PAY PAGE ---
    public function create(Request $request, int $order): View|RedirectResponse
    {
        $order = $this->ownOrder($request, $order);

        if ($redirect = $this->refuseUnlessPayable($order)) {
            return $redirect;
        }

        $order->load(['seller.user', 'payment', 'item', 'urgentRequest.category']);

        return view('payments.create', ['order' => $order]);
    }

    // --- UPLOAD THE RECEIPT ---
    public function store(Request $request, int $order): RedirectResponse
    {
        $order = $this->ownOrder($request, $order);

        if ($redirect = $this->refuseUnlessPayable($order)) {
            return $redirect;
        }

        $payment = $order->payment;

        /*
         | Re-checked on submit, not just hidden in the view. Between the page
         | loading and this request the seller may have verified the receipt
         | that was already there.
         */
        if ($payment !== null && ! $payment->canBeReplaced()) {
            return back()->with('problem', $payment->isVerified()
                ? 'This order is already paid for.'
                : 'Your receipt is with the seller. Wait for them to check it.');
        }

        $validated = $request->validate(
            [
                'receipt' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_RECEIPT_KILOBYTES],
            ],
            [
                'receipt.required' => 'Choose the screenshot of your transfer.',
                'receipt.image'    => 'That file is not an image.',
                'receipt.mimes'    => 'Upload a JPG or PNG screenshot.',
                'receipt.max'      => 'That image is larger than 4MB.',
            ]
        );

        // store() generates the filename; the one the browser sent is ignored,
        // so a crafted name cannot escape the directory.
        $path = $validated['receipt']->store('receipts', self::DISK);

        if (! $path) {
            return back()->with('problem', 'Your receipt was not saved. Choose the screenshot again and upload it.');
        }

        try {
            $oldPath = DB::transaction(function () use ($order, $path) {
                $current = Order::whereKey($order->orderID)->lockForUpdate()->firstOrFail();
                $payment = $current->payment()->lockForUpdate()->first();

                if ($current->orderStatus !== 'accepted' || ($payment && ! $payment->canBeReplaced())) {
                    throw new RuntimeException('The order or payment has changed.');
                }

                $oldPath = $payment?->receiptPath;
                if ($payment === null) {
                    $current->payment()->create(['receiptPath' => $path]);
                } else {
                    $payment->replaceReceipt($path);
                }
                return $oldPath;
            });
        } catch (RuntimeException $e) {
            Storage::disk(self::DISK)->delete($path);
            return back()->with('problem', 'This order changed while the page was open. Check its latest status before uploading again.');
        } catch (Throwable $e) {
            Storage::disk(self::DISK)->delete($path);
            throw $e;
        }

        // Only remove the old evidence AFTER the database points to the new file.
        if ($oldPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        app(TelegramAlerts::class)->paymentUploaded($order);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Receipt uploaded. '.$order->seller->user->userName
                .' will confirm it, and the work starts as soon as they do.');
    }

    /**
     * UC08 View Receipt: streams a receipt image.
     *
     * The file sits outside the web root, so this is the only way to see it,
     * and every request is checked. Both parties need it — the buyer to review
     * what they sent, the seller to verify it in UC21 Verify Payment — and an
     * administrator to adjudicate a dispute (UC32 View Order and Payment).
     */
    public function receipt(Request $request, int $order): StreamedResponse
    {
        $order = Order::with('payment')->findOrFail($order);
        $user  = $request->user();

        abort_unless($order->involves($user) || $user->isAdmin(), 404);
        abort_if($order->payment === null, 404);

        abort_unless(Storage::disk(self::DISK)->exists($order->payment->receiptPath), 404);

        return Storage::disk(self::DISK)->response($order->payment->receiptPath);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Payment happens in exactly one window: after the seller has accepted and
     * before the work starts. Anything else is refused with the reason.
     */
    private function refuseUnlessPayable(Order $order): ?RedirectResponse
    {
        if ($order->orderStatus === 'pending') {
            return redirect()->route('orders.show', $order)
                ->with('problem', 'Wait for the seller to accept before paying.');
        }

        if ($order->orderStatus === 'cancelled') {
            return redirect()->route('orders.show', $order)
                ->with('problem', 'This order was cancelled, so there is nothing to pay.');
        }

        // in_progress, delivered and completed all mean payment already cleared.
        if ($order->orderStatus !== 'accepted') {
            return redirect()->route('orders.show', $order)
                ->with('problem', 'This order is already paid for.');
        }

        if ($order->seller->qrCodePath === null) {
            return redirect()->route('orders.show', $order)
                ->with('problem', 'The seller has not set up their DuitNow QR yet. Message them before paying.');
        }

        return null;
    }

    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 403, 'Only student accounts place orders.');

        return $student;
    }

    /** Loaded through the buyer's own relation — see OrderController. */
    private function ownOrder(Request $request, int $id): Order
    {
        $buyer = $this->studentOrFail($request)->buyer;

        abort_if($buyer === null, 404);

        return $buyer->orders()->findOrFail($id);
    }
}
