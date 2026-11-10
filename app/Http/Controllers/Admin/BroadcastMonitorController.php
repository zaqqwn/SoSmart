<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Broadcast;
use App\Models\BroadcastResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC30 View Broadcast Details — read-only monitoring for the flagship Emergency Broadcast flow. */
class BroadcastMonitorController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $statusInput = $request->query('status', 'all');
        $searchInput = $request->query('q', '');

        $status = is_string($statusInput) && in_array(
            $statusInput,
            ['all', 'active', 'closed', 'expired'],
            true
        ) ? $statusInput : 'all';
        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, 100) : '';

        $broadcasts = Broadcast::query()
            ->with(['buyer.user', 'category', 'acceptedResponse.seller.user', 'order'])
            ->withCount('responses')
            ->when($status === 'active', fn (Builder $query) => $query->live())
            ->when($status === 'closed', fn (Builder $query) => $query->where('status', 'closed'))
            ->when($status === 'expired', fn (Builder $query) => $query->effectivelyExpired())
            ->when($term !== '', fn (Builder $query) => $this->applySearch($query, $term))
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.broadcasts.index', [
            'broadcasts' => $broadcasts,
            'statusFilter' => $status,
            'term' => $term,
            'summary' => [
                'all' => Broadcast::count(),
                'active' => Broadcast::live()->count(),
                'closed' => Broadcast::where('status', 'closed')->count(),
                'expired' => Broadcast::effectivelyExpired()->count(),
                'responses' => BroadcastResponse::count(),
                'converted' => Broadcast::whereHas('order')->count(),
            ],
        ]);
    }

    public function show(Broadcast $broadcast): View
    {
        $broadcast->load([
            'buyer.user.student',
            'category',
            'acceptedResponse.seller.user',
            'order.payment',
        ]);

        $broadcast->setRelation(
            'responses',
            $broadcast->responses()
                ->with('seller.user.student')
                ->orderBy('proposed_price')
                ->get()
        );

        return view('admin.broadcasts.show', ['broadcast' => $broadcast]);
    }

    private function applySearch(Builder $query, string $term): void
    {
        $numericId = ltrim($term, '#');

        $query->where(function (Builder $match) use ($term, $numericId) {
            if ($numericId !== '' && ctype_digit($numericId)) {
                $match->orWhere('id', (int) $numericId);
            }

            $match->orWhere('description', 'like', "%{$term}%")
                ->orWhereHas('buyer.user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"))
                ->orWhereHas('category', fn (Builder $category) => $category
                    ->where('name', 'like', "%{$term}%"));
        });
    }
}
