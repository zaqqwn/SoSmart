<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Order;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * The buyer's side of an order.
 *
 * UC06 Place Order        - store()
 * UC07 View Order         - index(), show()
 * UC08 Cancel Order       - cancel()
 * UC10 Mark as Received   - confirmReceipt()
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
    | UC06 Place Order
    |--------------------------------------------------------------------------
    */

    public function store(Request $request, Listing $listing): RedirectResponse
    {
        /*
         | Only these two fields are accepted, and Order::$fillable allows only
         | these two anyway — belt and braces.
         |
         | agreed_price is NOT here. It is read from the listing inside
         | Order::fromListing(). If the price came from the form, editing the
         | HTML would buy a RM65 textbook for RM1.
         */
        $validated = $request->validate(
            [
                'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
                'notes'    => ['nullable', 'string', 'max:500'],
                'listing_option_id' => ['nullable', 'integer'],
            ],
            [
                'quantity.integer' => 'Enter how many you want as a whole number.',
                'quantity.min'     => 'You have to order at least one.',
                'quantity.max'     => 'That is more than a student seller can take in one order.',
                'notes.max'        => 'Keep your note under 500 characters.',
                'listing_option_id.integer' => 'Choose one of the options offered by this seller.',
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
         | Placing an order is what makes you a buyer. Registration already
         | creates the row, so this is normally just a read — but a student who
         | does not have one acquires it here, in the same way publishing a
         | listing will make them a seller. Buyer and Seller are {overlapping}
         | subtypes: each role appears when the student first acts in it.
         */
        $buyer = $student->asBuyer();

        // Buying from yourself would put the same person on both sides of the
        // order, and later on both sides of the payment and the review.
        if ($listing->isOwnedBy($user)) {
            return back()->with('problem', 'This is your own listing, so you cannot order it.');
        }

        /*
         | Re-checked here rather than trusting the page that rendered the
         | form. The seller may have withdrawn the listing in the seconds
         | between the buyer opening the page and pressing Place order.
         */
        if (! $listing->isAvailable()) {
            return back()->with('problem', 'That listing was withdrawn while you were ordering. Nothing has been charged.');
        }

        if (! $listing->isOrderable()) {
            return back()->with('problem', 'This seller is not currently accepting orders.');
        }

        $optionId = isset($validated['listing_option_id'])
            ? (int) $validated['listing_option_id']
            : null;

        try {
            $order = Order::fromListing(
                $buyer,
                $listing,
                (int) $validated['quantity'],
                $validated['notes'] ?? null,
                $optionId
            );
        } catch (RuntimeException $exception) {
            return back()
                ->withErrors(['listing_option_id' => 'That option is no longer available. Choose again.'])
                ->withInput();
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Order placed. '.$listing->seller->user->name.' will confirm it shortly.');
    }

    /*
    |--------------------------------------------------------------------------
    | UC07 View Order, UC08 Cancel Order, UC10 Mark as Received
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
             | listing or the urgent request's category, and canBeCancelled() reads
             | the payment, so all four are loaded up front rather than one
             | query per row.
             */
            ->with(['listing.category', 'urgentRequest.category', 'seller.user', 'payment'])
            ->when($filter === 'open', fn ($query) => $query->open())
            ->when(
                in_array($filter, ['completed', 'cancelled'], true),
                fn ($query) => $query->withStatus($filter)
            )
            // No created_at on this table, so id order is insertion order.
            ->orderByDesc('id')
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

        $order->load(['listing.category', 'urgentRequest.category', 'seller.user', 'payment', 'review']);

        return view('orders.show', ['order' => $order]);
    }

    /**
     * UC08 Cancel Order.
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

        return back()->with('status', 'Order cancelled.');
    }

    /**
     * UC10 Mark as Received: the buyer confirming they received what they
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
