<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Student;
use App\Models\UrgentRequest;
use App\Services\TelegramAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The buyer's urgent request pages:
 *
 *   UC16 Create Urgent Request - create(), store()
 *   UC17 View Urgent Request   - index(), show()
 *
 * The seller's side (UC23 View Available Request, UC24 Accept Request) is in
 * AvailableUrgentRequestController, keeping each party's authorization rule
 * visible.
 */
class UrgentRequestController extends Controller
{
    private const BUYING_OFF = 'Turn on buying in your profile to post an urgent request.';

    private const PER_PAGE = 10;

    // --- THIS BUYER'S REQUESTS ---
    public function index(Request $request): View
    {
        $buyer  = $this->studentOrFail($request)->buyer;
        $filter = $request->query('filter', 'active');

        if (! in_array($filter, ['active', 'closed', 'cancelled', 'expired', 'all'], true)) {
            $filter = 'active';
        }

        if ($buyer === null) {
            return view('urgent-requests.index', [
                'urgentRequests' => UrgentRequest::whereRaw('1 = 0')->paginate(self::PER_PAGE),
                'filter'     => $filter,
                'counts'     => ['active' => 0, 'closed' => 0, 'cancelled' => 0, 'expired' => 0],
            ]);
        }

        $base = $buyer->urgentRequests();

        $urgentRequests = (clone $base)
            ->with(['category', 'order.seller.user'])
            ->when($filter === 'active', fn ($query) => $query->live())
            ->when($filter === 'closed', fn ($query) => $query->accepted())
            ->when($filter === 'cancelled', fn ($query) => $query->cancelled())
            ->when($filter === 'expired', fn ($query) => $query->effectivelyExpired())
            ->orderByDesc('urgentReqID')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('urgent-requests.index', [
            'urgentRequests' => $urgentRequests,
            'filter'     => $filter,
            'counts'     => [
                'active'  => (clone $base)->live()->count(),
                'closed'  => (clone $base)->accepted()->count(),
                'cancelled' => (clone $base)->cancelled()->count(),
                'expired' => (clone $base)->effectivelyExpired()->count(),
            ],
        ]);
    }

    // --- FORM ---
    public function create(Request $request): View|RedirectResponse
    {
        // Posting a request is buying. A seller-only student turns buying on first.
        if ($this->studentOrFail($request)->activeBuyer() === null) {
            return redirect()->route('profile.edit')->with('problem', self::BUYING_OFF);
        }

        return view('urgent-requests.create', [
            'categories' => Category::orderBy('categoryName')->get(),
        ]);
    }

    // --- POST FOR FIVE MINUTES ---
    public function store(Request $request): RedirectResponse
    {
        $student = $this->studentOrFail($request);

        if ($student->activeBuyer() === null) {
            return redirect()->route('profile.edit')->with('problem', self::BUYING_OFF);
        }

        $validated = $request->validate(
            [
                'categoryID' => ['required', 'integer', 'exists:categories,categoryID'],
                'urgentReqDesc' => ['nullable', 'string', 'max:1000'],
                // Required: sellers accept this exact price, so there is no
                // "make me an offer" any more.
                'urgentReqCompensation' => ['required', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            ],
            [
                'categoryID.required'  => 'Choose the type of help you need.',
                'categoryID.integer'   => 'Choose a valid category.',
                'categoryID.exists'    => 'That category is no longer available.',
                'urgentReqDesc.max'     => 'Keep the request description under 1,000 characters.',
                'urgentReqCompensation.required' => 'Choose how much you will pay.',
                'urgentReqCompensation.decimal' => 'Enter a valid amount with no more than two decimal places.',
                'urgentReqCompensation.min'      => 'The price must be at least RM0.01.',
                'urgentReqCompensation.max'      => 'The price is too large.',
            ]
        );

        $buyer = $student->activeBuyer();

        [$urgentRequest, $recipientIds] = DB::transaction(function () use ($buyer, $validated) {
            $urgentRequest = UrgentRequest::raise(
                $buyer,
                (int) $validated['categoryID'],
                (string) $validated['urgentReqCompensation'],
                $validated['urgentReqDesc'] ?? null
            );

            // Matching sellers see the request in Available work and its
            // navigation count; the count here only words the confirmation.
            $sellerIds = $urgentRequest->targetSellers()->pluck('sellerID')->all();

            return [$urgentRequest, $sellerIds];
        });

        // Telegram: every matching seller hears about it straight away.
        app(TelegramAlerts::class)->urgentRequestPosted($urgentRequest, $recipientIds);

        $matchedCount = count($recipientIds);
        $sellerWord = $matchedCount === 1 ? 'seller' : 'sellers';

        return redirect()
            ->route('urgent-requests.show', $urgentRequest)
            ->with(
                'status',
                "Urgent request posted for five minutes. {$matchedCount} matching {$sellerWord} can see it under Available work."
            );
    }

    // --- ONE REQUEST OWNED BY THIS BUYER ---
    public function show(Request $request, int $urgentRequest): View
    {
        $buyer = $this->studentOrFail($request)->buyer;
        abort_if($buyer === null, 404);

        $urgentRequest = $buyer->urgentRequests()
            ->with(['category', 'order.seller.user'])
            ->findOrFail($urgentRequest);

        return view('urgent-requests.show', ['urgentRequest' => $urgentRequest]);
    }

    // --- STUDENTS ONLY ---
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;
        abort_if($student === null, 403, 'Only student accounts can post urgent requests.');

        return $student;
    }
}
