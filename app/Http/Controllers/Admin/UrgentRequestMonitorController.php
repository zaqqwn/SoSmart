<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UrgentRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC33 View Urgent Request Details — read-only monitoring for the flagship Urgent Request flow. */
class UrgentRequestMonitorController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $statusInput = $request->query('status', 'all');
        $searchInput = $request->query('q', '');

        $status = is_string($statusInput) && in_array(
            $statusInput,
            ['all', 'active', 'closed', 'cancelled', 'expired'],
            true
        ) ? $statusInput : 'all';
        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, 100) : '';

        $urgentRequests = UrgentRequest::query()
            ->with(['buyer.user', 'category', 'order.seller.user'])
            ->when($status === 'active', fn (Builder $query) => $query->live())
            ->when($status === 'closed', fn (Builder $query) => $query->accepted())
            ->when($status === 'cancelled', fn (Builder $query) => $query->cancelled())
            ->when($status === 'expired', fn (Builder $query) => $query->effectivelyExpired())
            ->when($term !== '', fn (Builder $query) => $this->applySearch($query, $term))
            ->orderByDesc('urgentReqID')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.urgent-requests.index', [
            'urgentRequests' => $urgentRequests,
            'statusFilter' => $status,
            'term' => $term,
            'summary' => [
                'all' => UrgentRequest::count(),
                'active' => UrgentRequest::live()->count(),
                'closed' => UrgentRequest::accepted()->count(),
                'cancelled' => UrgentRequest::cancelled()->count(),
                'expired' => UrgentRequest::effectivelyExpired()->count(),
                'converted' => UrgentRequest::whereHas('order')->count(),
            ],
        ]);
    }

    public function show(UrgentRequest $urgentRequest): View
    {
        $urgentRequest->load([
            'buyer.user.student',
            'category',
            'order.seller.user.student',
            'order.payment',
        ]);

        return view('admin.urgent-requests.show', ['urgentRequest' => $urgentRequest]);
    }

    private function applySearch(Builder $query, string $term): void
    {
        $numericId = ltrim($term, '#');

        $query->where(function (Builder $match) use ($term, $numericId) {
            if ($numericId !== '' && ctype_digit($numericId)) {
                $match->orWhere('urgentReqID', (int) $numericId);
            }

            $match->orWhere('urgentReqDesc', 'like', "%{$term}%")
                ->orWhereHas('buyer.user', fn (Builder $user) => $user
                    ->where('userName', 'like', "%{$term}%")
                    ->orWhere('userEmail', 'like', "%{$term}%"))
                ->orWhereHas('category', fn (Builder $category) => $category
                    ->where('categoryName', 'like', "%{$term}%"));
        });
    }
}
