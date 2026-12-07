<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * UC09 View Product and Service (Admin side) — index(), show().
 * UC28 Update Product and Service Status — remove(), restore().
 */
class ListingModerationController extends Controller
{
    private const PER_PAGE = 10;

    private const MAX_SEARCH_LENGTH = 100;

    // --- SEARCHABLE LISTING DIRECTORY ---
    public function index(Request $request): View
    {
        $statusInput = $request->query('status', 'all');
        $categoryInput = $request->query('category', 'all');
        $searchInput = $request->query('q', '');

        $status = is_string($statusInput) && in_array(
            $statusInput,
            ['all', 'available', 'unavailable', 'removed'],
            true
        ) ? $statusInput : 'all';

        $categoryId = is_string($categoryInput) && ctype_digit($categoryInput)
            ? (int) $categoryInput
            : null;

        $term = is_string($searchInput)
            ? mb_substr(trim($searchInput), 0, self::MAX_SEARCH_LENGTH)
            : '';

        $listings = Listing::query()
            ->with(['category', 'seller.user'])
            ->withCount(['orders', 'options'])
            ->when($status === 'available', fn (Builder $query) => $query
                ->where('moderation_status', 'visible')
                ->where('availability_status', 'available'))
            ->when($status === 'unavailable', fn (Builder $query) => $query
                ->where('moderation_status', 'visible')
                ->where('availability_status', 'unavailable'))
            ->when($status === 'removed', fn (Builder $query) => $query
                ->where('moderation_status', 'removed'))
            ->when($categoryId !== null, fn (Builder $query) => $query
                ->where('category_id', $categoryId))
            ->when($term !== '', function (Builder $query) use ($term) {
                $query->where(function (Builder $match) use ($term) {
                    $match->where('title', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%")
                        ->orWhereHas('seller.user', fn (Builder $user) => $user
                            ->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.listings.index', [
            'listings' => $listings,
            'categories' => Category::orderBy('name')->get(),
            'statusFilter' => $status,
            'categoryFilter' => $categoryId,
            'term' => $term,
            'counts' => [
                'all' => Listing::count(),
                'available' => Listing::where('moderation_status', 'visible')
                    ->where('availability_status', 'available')->count(),
                'unavailable' => Listing::where('moderation_status', 'visible')
                    ->where('availability_status', 'unavailable')->count(),
                'removed' => Listing::where('moderation_status', 'removed')->count(),
            ],
        ]);
    }

    // --- ONE LISTING WITH ITS OWNER AND ORDER HISTORY ---
    public function show(Listing $listing): View
    {
        $listing->load(['category', 'seller.user', 'options'])->loadCount('orders');

        return view('admin.listings.show', ['listing' => $listing]);
    }

    // --- HIDE CONTENT WHILE PRESERVING TRANSACTION HISTORY ---
    public function remove(Listing $listing): RedirectResponse
    {
        return $this->changeModerationStatus($listing, 'visible', 'removed');
    }

    // --- UNDO A MODERATION MISTAKE ---
    public function restore(Listing $listing): RedirectResponse
    {
        return $this->changeModerationStatus($listing, 'removed', 'visible');
    }

    private function changeModerationStatus(
        Listing $listing,
        string $expected,
        string $next
    ): RedirectResponse {
        $changed = DB::transaction(function () use ($listing, $expected, $next) {
            $locked = Listing::query()->lockForUpdate()->findOrFail($listing->id);

            if ($locked->moderation_status !== $expected) {
                return false;
            }

            $next === 'removed' ? $locked->removeByAdmin() : $locked->restoreByAdmin();

            return true;
        });

        if (! $changed) {
            $message = $next === 'removed'
                ? 'This listing has already been removed.'
                : 'This listing is already visible.';

            return redirect()->route('admin.listings.show', $listing)->with('problem', $message);
        }

        $message = $next === 'removed'
            ? 'Listing removed from the marketplace. Its order history was preserved.'
            : 'Listing restored. The seller\'s own availability setting was preserved.';

        return redirect()->route('admin.listings.show', $listing)->with('status', $message);
    }
}
