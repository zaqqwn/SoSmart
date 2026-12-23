<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Seller;
use App\Models\Student;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The seller's side of an order:
 *
 *   UC19 View Incoming Order    - index(), show()
 *   UC20 Verify Incoming Order  - accept(), decline()
 *   UC22 Mark as Delivered      - markDelivered()
 *
 * The mirror of App\Http\Controllers\OrderController, which is the buyer's.
 * Same rows, opposite party, and a different set of legal moves:
 *
 *   pending      seller accepts or declines
 *   accepted     the BUYER's move — pay and upload a receipt (UC13 Make Payment)
 *   in_progress  seller delivers
 *   delivered    the BUYER's move — confirm receipt (UC14 Mark as Received)
 *
 * in_progress is never reached from here. Payment::verify() calls
 * Order::startWork(), so work begins the moment money is confirmed
 * (UC21 Verify Payment) rather than when a seller remembers to press a button.
 */
class OrderController extends Controller
{
    private const PER_PAGE = 10;

    // --- EVERY ORDER PLACED WITH THIS SELLER ---
    public function index(Request $request): View
    {
        // A read, so no seller row is created here.
        $seller = $this->studentOrFail($request)->seller;
        $filter = $request->query('filter', 'open');
        if (! in_array($filter, ['action', 'open', 'completed', 'cancelled', 'all'], true)) {
            $filter = 'open';
        }

        if ($seller === null) {
            return view('selling.orders.index', [
                'orders'      => Order::whereRaw('1 = 0')->paginate(self::PER_PAGE),
                'filter'      => $filter,
                'counts'      => ['open' => 0, 'completed' => 0, 'cancelled' => 0],
                'actionCount' => 0,
            ]);
        }

        $orders = $seller->orders()
            // sourceLabel() reads the item or the urgent request's category, and
            // the row shows the buyer's name, so all three load up front.
            ->with(['item', 'urgentRequest.category', 'buyer.user', 'payment'])
            ->when($filter === 'action', fn ($query) => $query->needsSellerAction())
            ->when($filter === 'open', fn ($query) => $query->open())
            ->when(
                in_array($filter, ['completed', 'cancelled'], true),
                fn ($query) => $query->withStatus($filter)
            )
            ->orderByDesc('orderID')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('selling.orders.index', [
            'orders' => $orders,
            'filter' => $filter,
            'counts' => [
                'open'      => $seller->orders()->open()->count(),
                'completed' => $seller->orders()->withStatus('completed')->count(),
                'cancelled' => $seller->orders()->withStatus('cancelled')->count(),
            ],
            // The number waiting on the seller, shown in the heading.
            'actionCount' => $seller->orders()->needsSellerAction()->count(),
        ]);
    }

    // --- ONE ORDER IN FULL ---
    public function show(Request $request, int $order): View
    {
        $order = $this->ownOrder($request, $order);

        $order->load(['item.category', 'urgentRequest.category', 'buyer.user', 'payment', 'review']);

        return view('selling.orders.show', ['order' => $order]);
    }

    /*
    |--------------------------------------------------------------------------
    | The seller's three moves
    |--------------------------------------------------------------------------
    | Each one asks the model, and each one re-checks on submit rather than
    | trusting the page: the buyer may have cancelled while this sat open.
    */

    public function accept(Request $request, int $order): RedirectResponse
    {
        $order = $this->ownOrder($request, $order);

        try {
            $order->accept();
        } catch (RuntimeException $e) {
            return back()->with('problem', 'That order is no longer waiting to be accepted.');
        }

        app(TelegramAlerts::class)->orderAccepted($order);

        return back()->with('status',
            'Accepted. '.$order->buyer->user->userName.' can now pay you '.$order->displayTotal().'.');
    }

    public function decline(Request $request, int $order): RedirectResponse
    {
        $order = $this->ownOrder($request, $order);

        try {
            $order->decline();
        } catch (RuntimeException $e) {
            return back()->with('problem', 'That order can no longer be declined.');
        }

        app(TelegramAlerts::class)->orderDeclined($order);

        return back()->with('status', 'Order declined. Nothing has been charged.');
    }

    public function markDelivered(Request $request, int $order): RedirectResponse
    {
        $order = $this->ownOrder($request, $order);

        try {
            $order->markDelivered();
        } catch (RuntimeException $e) {
            return back()->with('problem',
                'Only an order that is in progress can be marked delivered. Payment has to clear first.');
        }

        app(TelegramAlerts::class)->orderDelivered($order);

        return back()->with('status',
            'Marked as delivered. '.$order->buyer->user->userName.' has '
            .Order::AUTO_COMPLETE_AFTER_MINUTES.' minutes to confirm before it closes automatically.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /** Null only for an administrator, who has no students row. */
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 403, 'Only student accounts sell.');

        return $student;
    }

    /**
     * Loads an order THROUGH the signed-in seller's own relation, so another
     * seller's order is simply not found rather than found and then refused.
     * 404 rather than 403, because a 403 confirms the order exists.
     */
    private function ownOrder(Request $request, int $id): Order
    {
        $seller = $this->studentOrFail($request)->seller;

        abort_if($seller === null, 404);

        return $seller->orders()->findOrFail($id);
    }
}
