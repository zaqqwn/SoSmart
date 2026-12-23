<?php

namespace App\Http\Controllers;

use App\Exceptions\ItemNotOrderable;
use App\Models\Item;
use App\Models\Order;
use App\Models\Student;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The buyer's side of an order.
 *
 * UC10 Place Order        - store()
 * UC11 View Order         - index(), show()
 * UC12 Cancel Order       - cancel()
 * UC14 Mark as Received   - confirmReceipt()
 *
 * The seller's side is Seller\OrderController: same rows, opposite party,
 * different permissions.
 */
class OrderController extends Controller
{
    /** Enough for 200 pages of printing, not enough to be nonsense. */
    private const MAX_QUANTITY = 999;

    private const PER_PAGE = 10;

    /*
    |--------------------------------------------------------------------------
    | UC10 Place Order
    |--------------------------------------------------------------------------
    */

    public function store(Request $request, Item $item): RedirectResponse
    {
        /*
         | Only these two fields are accepted, and Order::$fillable allows only
         | these two anyway — belt and braces.
         |
         | agreedPrice is NOT here. It is read from the item inside
         | Order::fromItem(). If the price came from the form, editing the
         | HTML would buy a RM65 textbook for RM1.
         */
        $validated = $request->validate(
            [
                'orderQuantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
                'orderNotes'    => ['nullable', 'string', 'max:500'],
                'itemOptionID' => ['nullable', 'integer'],
            ],
            [
                'orderQuantity.integer' => 'Enter how many you want as a whole number.',
                'orderQuantity.min' => 'You have to order at least one.',
                'orderQuantity.max' => 'That is more than a student seller can take in one order.',
                'orderNotes.max'    => 'Keep your note under 500 characters.',
                'itemOptionID.integer' => 'Choose one of the options offered by this seller.',
            ]
        );

        $user    = $request->user();
        $student = $user->student;

        // Absent only for an administrator, who has no students row and so
        // cannot be represented as a buyer at all.
        if ($student === null) {
            return back()->with('problem', 'Only student accounts can place orders.');
        }

        /*
         | Ordering needs buying switched on (19 December 2026). A student who
         | chose Sell only, or turned buying off, is told where to turn it on
         | rather than silently made a buyer.
         */
        $buyer = $student->activeBuyer();

        if ($buyer === null) {
            return back()->with('problem', 'Turn on buying in your profile to order.');
        }

        $optionId = isset($validated['itemOptionID'])
            ? (int) $validated['itemOptionID']
            : null;

        /*
         | Whether the item can still be ordered (own item, paused,
         | deleted, removed by an admin, seller suspended) is decided inside
         | fromItem(), on the locked row. The page that rendered the form
         | may be minutes old, so this controller only reports the answer.
         */
        try {
            $order = Order::fromItem(
                $buyer,
                $item,
                (int) $validated['orderQuantity'],
                $validated['orderNotes'] ?? null,
                $optionId
            );
        } catch (ItemNotOrderable $refusal) {
            return back()->with('problem', $refusal->getMessage());
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['itemOptionID' => 'That option is no longer available. Choose again.'])
                ->withInput();
        }

        // Telegram (19 December 2026): tell the seller a new order is waiting.
        app(TelegramAlerts::class)->newOrder($order);

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Order placed. '.$item->seller->user->userName.' will confirm it shortly.');
    }

    /*
    |--------------------------------------------------------------------------
    | UC11 View Order, UC12 Cancel Order, UC14 Mark as Received
    |--------------------------------------------------------------------------
    */

    // --- EVERY ORDER THIS BUYER HAS PLACED ---
    public function index(Request $request): View
    {
        // A read, so the buyer row is NOT created here — a student who has
        // never ordered has no orders to show, which the empty state already
        // says. Only placing an order acquires the role.
        $buyer = $this->studentOrFail($request)->buyer;

        // 'open' is the default view: an order that is finished or called off
        // needs no attention.
        $filter = $request->query('filter', 'open');
        if (! in_array($filter, ['open', 'completed', 'cancelled', 'all'], true)) {
            $filter = 'open';
        }

        if ($buyer === null) {
            return view('orders.index', [
                'orders' => Order::whereRaw('1 = 0')->paginate(self::PER_PAGE),
                'filter' => $filter,
                'counts' => ['open' => 0, 'completed' => 0, 'cancelled' => 0],
            ]);
        }

        $orders = $buyer->orders()
            /*
             | Every relation the list touches. sourceLabel() reads either the
             | item or the urgent request's category, and canBeCancelled() reads
             | the payment, so all four are loaded up front rather than one
             | query per row.
             */
            ->with(['item.category', 'urgentRequest.category', 'seller.user', 'payment'])
            ->when($filter === 'open', fn ($query) => $query->open())
            ->when(
                in_array($filter, ['completed', 'cancelled'], true),
                fn ($query) => $query->withStatus($filter)
            )
            // No created_at on this table, so id order is insertion order.
            ->orderByDesc('orderID')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'filter' => $filter,
            'counts' => [
                'open'      => $buyer->orders()->open()->count(),
                'completed' => $buyer->orders()->withStatus('completed')->count(),
                'cancelled' => $buyer->orders()->withStatus('cancelled')->count(),
            ],
        ]);
    }

    // --- ONE ORDER IN FULL ---
    public function show(Request $request, int $order): View
    {
        $order = $this->findOwnOrder($request, $order);

        $order->load(['item.category', 'urgentRequest.category', 'seller.user', 'payment', 'review']);

        return view('orders.show', ['order' => $order]);
    }

    /**
     * UC12 Cancel Order.
     *
     * Order::canBeCancelled() is the real rule: only before the payment has
     * been verified. Once the money has landed the seller has already started,
     * and letting the buyer walk away is exactly the abuse this system exists
     * to prevent.
     */
    public function cancel(Request $request, int $order): RedirectResponse
    {
        $order = $this->findOwnOrder($request, $order);

        try {
            $order->cancel();
        } catch (RuntimeException $e) {
            // Reached if the seller verified payment while this page was open.
            return back()->with('problem', 'This order can no longer be cancelled. Message the seller instead.');
        }

        app(TelegramAlerts::class)->orderCancelled($order);

        return back()->with('status', 'Order cancelled.');
    }

    /**
     * UC14 Mark as Received: the buyer confirming they received what they
     * paid for, which closes the order.
     *
     * A scheduled job that completes a silent buyer's order after
     * Order::AUTO_COMPLETE_AFTER_MINUTES is planned but NOT built yet, so
     * today this button is the only way an order reaches completed.
     */
    public function confirmReceipt(Request $request, int $order): RedirectResponse
    {
        $order = $this->findOwnOrder($request, $order);

        try {
            $order->markReceived();
        } catch (RuntimeException $e) {
            return back()->with('problem', 'That order is not waiting for your confirmation.');
        }

        app(TelegramAlerts::class)->orderCompleted($order);

        return back()->with('status', 'Thanks — order completed. You can leave a review now.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * The signed-in user as a Student.
     *
     * Null only for an administrator: they have no students row, so they
     * cannot be a buyer at all. That — not "you have never ordered anything" —
     * is the only thing 403 means here.
     */
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 403, 'Only student accounts have orders.');

        return $student;
    }

    /**
     * Loads an order THROUGH the buyer's own relation.
     *
     * Deliberately not Order::findOrFail() followed by an ownership check:
     * this way another student's order is simply not found, so there is never
     * a moment where the request is holding a record it is not entitled to.
     *
     * It also 404s rather than 403s. A 403 would confirm that the order
     * exists, which is itself a small leak.
     *
     * A student with no buyer row owns no orders, so everything 404s — no row
     * is created just because somebody typed an order id into the address bar.
     */
    private function findOwnOrder(Request $request, int $id): Order
    {
        $buyer = $this->studentOrFail($request)->buyer;

        abort_if($buyer === null, 404);

        return $buyer->orders()->findOrFail($id);
    }
}
