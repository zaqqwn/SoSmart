<?php

namespace App\Http\Controllers;

use App\Models\Broadcast;
use App\Models\Category;
use App\Models\Student;
use App\Services\BroadcastPush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The buyer's emergency request pages:
 *
 *   UC12 Create Broadcast - create(), store()
 *   UC13 View Broadcast   - index(), show()
 *
 * Seller responses (UC20 View Available Request, UC21 Respond Request) and
 * UC14 Accept Response use separate controllers, keeping each party's
 * authorization rule visible.
 */
class BroadcastController extends Controller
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
            return view('broadcasts.index', [
                'broadcasts' => Broadcast::whereRaw('1 = 0')->paginate(self::PER_PAGE),
                'filter'     => $filter,
                'counts'     => ['active' => 0, 'closed' => 0, 'expired' => 0],
            ]);
        }

        $base = $buyer->broadcasts();

        $broadcasts = (clone $base)
            ->with('category')
            ->withCount('responses')
            ->when($filter === 'active', fn ($query) => $query->live())
            ->when($filter === 'closed', fn ($query) => $query->where('status', 'closed'))
            ->when($filter === 'expired', fn ($query) => $query->effectivelyExpired())
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('broadcasts.index', [
            'broadcasts' => $broadcasts,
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

        return view('broadcasts.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    // --- POST FOR FIVE MINUTES ---
    public function store(Request $request, BroadcastPush $push): RedirectResponse
    {
        $student = $this->studentOrFail($request);

        $validated = $request->validate(
            [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'description' => ['nullable', 'string', 'max:1000'],
                'compensation' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
            ],
            [
                'category_id.required' => 'Choose the type of help you need.',
                'category_id.integer'  => 'Choose a valid category.',
                'category_id.exists'   => 'That category is no longer available.',
                'description.max'      => 'Keep the request description under 1,000 characters.',
                'compensation.decimal' => 'Enter a valid amount with no more than two decimal places.',
                'compensation.min'     => 'The suggested amount must be at least RM0.01.',
                'compensation.max'     => 'The suggested amount is too large.',
            ]
        );

        // A write action may create the overlapping Buyer subtype if an old
        // imported/student fixture somehow has no buyer row yet.
        $buyer = $student->asBuyer();

        [$broadcast, $recipientIds] = DB::transaction(function () use ($buyer, $validated) {
            $broadcast = Broadcast::raise(
                $buyer,
                (int) $validated['category_id'],
                $validated['description'] ?? null,
                isset($validated['compensation']) ? (string) $validated['compensation'] : null
            );

            // Matching sellers see the request in Available work; subscribed
            // phones also get a best-effort push alert below.
            $sellerIds = $broadcast->targetSellers()->pluck('seller_id')->all();

            return [$broadcast, $sellerIds];
        });

        $push->queue($broadcast, $recipientIds);

        $matchedCount = count($recipientIds);
        $sellerWord = $matchedCount === 1 ? 'seller' : 'sellers';

        return redirect()
            ->route('broadcasts.show', $broadcast)
            ->with(
                'status',
                "Emergency request posted for five minutes. {$matchedCount} matching {$sellerWord} can see it under Available work."
            );
    }

    // --- ONE REQUEST OWNED BY THIS BUYER ---
    public function show(Request $request, int $broadcast): View
    {
        $buyer = $this->studentOrFail($request)->buyer;
        abort_if($buyer === null, 404);

        $broadcast = $buyer->broadcasts()
            ->with([
                'category',
                'order',
                'responses' => function ($responses) {
                    $responses->cheapestFirst()->with([
                        'seller' => function ($seller) {
                            $seller->with('user')
                                ->withAvg('reviews', 'rating')
                                ->withCount('reviews');
                        },
                    ]);
                },
            ])
            ->withCount('responses')
            ->findOrFail($broadcast);

        return view('broadcasts.show', ['broadcast' => $broadcast]);
    }

    // --- STUDENTS ONLY ---
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;
        abort_if($student === null, 403, 'Only student accounts can post emergency requests.');

        return $student;
    }
}
