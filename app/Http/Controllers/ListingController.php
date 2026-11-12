<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC05 View Product and Service - the marketplace list and one listing's
 * detail, as a buyer sees them.
 *
 * Seller-side listing management (UC14 Manage Product and Service) is
 * Seller\ListingController. Same table, different audience: this one is read
 * only and shows every seller's work, that one writes and only ever touches
 * your own rows.
 */
class ListingController extends Controller
{
    /** Two rows of three on a desktop grid. */
    private const PER_PAGE = 6;

    /** A search box is not a place to accept an essay. */
    private const MAX_TERM_LENGTH = 100;

    // --- THE MARKETPLACE ---
    public function index(Request $request): View
    {
        // The filter bar shows every category whatever is selected, so this
        // one query serves both the tabs and the lookup below.
        $categories = Category::orderBy('name')->get();

        $searchInput = $request->query('q', '');
        $categoryInput = $request->query('category', '');
        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, self::MAX_TERM_LENGTH) : '';
        $slug = is_string($categoryInput) ? trim($categoryInput) : '';

        // An unknown slug means no filter rather than a 404. A stale bookmark
        // or a mistyped url should land on the marketplace, not an error page.
        $activeCategory = $slug === '' ? null : $categories->firstWhere('slug', $slug);

        $listings = Listing::query()
            ->available()

            /*
             | Eager loading. Without it, a page of six cards runs one query
             | for the listings and then three more per card - category,
             | seller, seller's user - which is the N+1 problem. with() fetches
             | all of them in a fixed number of queries instead.
             |
             | withAvg / withCount add the rating as a subquery on the seller
             | row. Calling $seller->averageRating() in the view would be a
             | fresh query per card, which is the same problem again.
             */
            ->with([
                'category',
                'seller' => fn ($query) => $query
                    ->withAvg('reviews', 'rating')
                    ->withCount('reviews'),
                'seller.user',
            ])
            ->withCount('options')

            // when() only applies the scope if the condition holds, so the
            // unfiltered marketplace and a filtered one are the same code path.
            ->when($activeCategory, fn ($query, $category) => $query->inCategory($category->id))
            ->when($term !== '', fn ($query) => $query->search($term))

            // The domain tables carry no created_at, so there is no timestamp
            // to sort on. id descending is insertion order, which is newest
            // first for an auto-increment key.
            ->orderByDesc('id')

            ->paginate(self::PER_PAGE)

            // Carries ?category= and ?q= onto the page 2 links. Without it,
            // paging through a filtered list silently drops the filter.
            ->withQueryString();

        return view('listings.index', [
            'listings'       => $listings,
            'categories'     => $categories,
            'activeCategory' => $activeCategory,
            'term'           => $term,
        ]);
    }

    // --- ONE LISTING IN FULL ---
    public function show(Listing $listing): View
    {
        // Administrative removal means the content is no longer public even
        // when somebody still has its old URL. Historical orders keep the row.
        abort_if($listing->isRemovedByAdmin(), 404);

        /*
         | A withdrawn listing is still shown, with the order form replaced by
         | a notice. Returning 404 would claim the listing does not exist, when
         | in fact it does and its seller has simply paused it — a shared link
         | should explain that rather than look broken.
         */

        // load() is with() for a model already fetched. Route model binding
        // has resolved the listing before this method runs.
        $listing->load([
            'category',
            'seller' => fn ($query) => $query
                ->withAvg('reviews', 'rating')
                ->withCount('reviews'),
            'seller.user',
            'options',
            // The prototype treats reputation as part of the buying decision.
            // These are the latest visible reviews across this seller's
            // completed orders. Admin-removed reviews are already excluded by
            // Seller::reviews(), and the buyer is eager loaded for each name.
            'seller.reviews' => fn ($query) => $query
                ->with('order.buyer.user')
                ->orderByDesc('review_date')
                ->limit(3),
        ]);

        return view('listings.show', ['listing' => $listing]);
    }
}
