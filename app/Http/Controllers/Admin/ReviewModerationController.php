<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 *   UC30 View Reviews    - index()
 *   UC31 Update Review Status - remove(), restore()
 */
class ReviewModerationController extends Controller
{
    private const PER_PAGE = 12;

    public function index(Request $request): View
    {
        $statusInput = $request->query('status', 'visible');
        $ratingInput = $request->query('rating', 'all');
        $searchInput = $request->query('q', '');

        $status = is_string($statusInput) && in_array($statusInput, ['all', 'visible', 'removed'], true)
            ? $statusInput
            : 'visible';

        $rating = is_string($ratingInput) && in_array($ratingInput, ['1', '2', '3', '4', '5'], true)
            ? (int) $ratingInput
            : null;

        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, 100) : '';

        $reviews = Review::query()
            ->with([
                'order.buyer.user',
                'order.seller.user',
                'order.item',
                'order.urgentRequest.category',
            ])
            ->when($status !== 'all', fn (Builder $query) => $query
                ->where('reviewStatus', $status))
            ->when($rating !== null, fn (Builder $query) => $query->where('reviewRating', $rating))
            ->when($term !== '', function (Builder $query) use ($term) {
                $query->where(function (Builder $match) use ($term) {
                    $match->where('reviewDesc', 'like', "%{$term}%")
                        ->orWhere('orderID', 'like', "%{$term}%")
                        ->orWhereHas('order.buyer.user', fn (Builder $user) => $user
                            ->where('userName', 'like', "%{$term}%"))
                        ->orWhereHas('order.seller.user', fn (Builder $user) => $user
                            ->where('userName', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('reviewDate')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $visible = Review::query()->where('reviewStatus', 'visible');

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'statusFilter' => $status,
            'ratingFilter' => $rating,
            'term' => $term,
            'summary' => [
                'visible' => (clone $visible)->count(),
                'removed' => Review::where('reviewStatus', 'removed')->count(),
                'average' => (clone $visible)->avg('reviewRating'),
            ],
        ]);
    }

    public function remove(Review $review): RedirectResponse
    {
        return $this->changeModerationStatus($review, 'visible', 'removed');
    }

    public function restore(Review $review): RedirectResponse
    {
        return $this->changeModerationStatus($review, 'removed', 'visible');
    }

    private function changeModerationStatus(
        Review $review,
        string $expected,
        string $next
    ): RedirectResponse {
        $changed = DB::transaction(function () use ($review, $expected, $next) {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->reviewID);

            if ($locked->reviewStatus !== $expected) {
                return false;
            }

            $next === 'removed' ? $locked->removeByAdmin() : $locked->restoreByAdmin();

            return true;
        });

        if (! $changed) {
            $message = $next === 'removed'
                ? 'This review has already been removed.'
                : 'This review is already visible.';

            return redirect()->route('admin.reviews.index')->with('problem', $message);
        }

        $message = $next === 'removed'
            ? 'Review removed from public view. Its order link was preserved.'
            : 'Review restored to the seller\'s rating and order history.';

        return redirect()->route('admin.reviews.index')->with('status', $message);
    }
}
