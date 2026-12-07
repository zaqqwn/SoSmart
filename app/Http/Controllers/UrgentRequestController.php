<?php

namespace App\Http\Controllers;

use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\Student;
use App\Services\UrgentRequestPush;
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
    private const PER_PAGE = 10;

    // --- THIS BUYER'S REQUESTS ---
    public function index(Request $request): View
    {
        $buyer  = $this->studentOrFail($request)->buyer;
        $filter = $request->query('filter', 'active');

        if (! in_array($filter, ['active', 'closed', 'expired', 'all'], true)) {
            $filter = 'active';
        }

        if ($buyer === null) {
            return view('urgent-requests.index', [
                'urgentRequests' => UrgentRequest::whereRaw('1 = 0')->paginate(self::PER_PAGE),
                'filter'     => $filter,
                'counts'     => ['active' => 0, 'closed' => 0, 'expired' => 0],
            ]);
        }

        $base = $buyer->urgentRequests();

        $urgentRequests = (clone $base)
            ->with(['category', 'order.seller.user'])
            ->when($filter === 'active', fn ($query) => $query->live())
            ->when($filter === 'closed', fn ($query) => $query->where('status', 'closed'))
            ->when($filter === 'expired', fn ($query) => $query->effectivelyExpired())
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('urgent-requests.index', [
            'urgentRequests' => $urgentRequests,
            'filter'     => $filter,
            'counts'     => [
                'active'  => (clone $base)->live()->count(),
                'closed'  => (clone $base)->where('status', 'closed')->count(),
                'expired' => (clone $base)->effectivelyExpired()->count(),
            ],
        ]);
    }

    // --- FORM ---
    public function create(Request $request): View
    {
        $this->studentOrFail($request);

        return view('urgent-requests.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    // --- POST FOR FIVE MINUTES ---
    public function store(Request $request, UrgentRequestPush $push): RedirectResponse
    {
        $student = $this->studentOrFail($request);

        $validated = $request->validate(
            [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'description' => ['nullable', 'string', 'max:1000'],
                // Required: sellers accept this exact price, so there is no
                // "make me an offer" any more.
                'compensation' => ['required', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            ],
            [
                'category_id.required'  => 'Choose the type of help you need.',
                'category_id.integer'   => 'Choose a valid category.',
                'category_id.exists'    => 'That category is no longer available.',
                'description.max'       => 'Keep the request description under 1,000 characters.',
                'compensation.required' => 'Choose how much you will pay.',
                'compensation.decimal'  => 'Enter a valid amount with no more than two decimal places.',
                'compensation.min'      => 'The price must be at least RM0.01.',
                'compensation.max'      => 'The price is too large.',
            ]
        );

        // A write action may create the overlapping Buyer subtype if an old
        // imported/student fixture somehow has no buyer row yet.
        $buyer = $student->asBuyer();

        [$urgentRequest, $recipientIds] = DB::transaction(function () use ($buyer, $validated) {
            $urgentRequest = UrgentRequest::raise(
                $buyer,
                (int) $validated['category_id'],
                (string) $validated['compensation'],
                $validated['description'] ?? null
            );

            // Matching sellers see the request in Available work; subscribed
            // phones also get a best-effort push alert below.
            $sellerIds = $urgentRequest->targetSellers()->pluck('seller_id')->all();

            return [$urgentRequest, $sellerIds];
        });

        $push->queue($urgentRequest, $recipientIds);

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
