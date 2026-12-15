<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC09 View Product and Service - the marketplace list and one item's
 * detail, as a buyer sees them.
 *
 * Seller-side item management (UC18 Manage Product and Service) is
 * Seller\ItemController. Same table, different audience: this one is read
 * only and shows every seller's work, that one writes and only ever touches
 * your own rows.
 */
class ItemController extends Controller
{
    /**
     * Four rows of five on a wide screen, five rows of four on a laptop
     * (15 December 2026: was 6, which left most of the wider feed empty
     * and hid most of the catalogue behind page links).
     */
    private const PER_PAGE = 20;

    /** Latest reviews shown on the item page; the heading still counts them all. */
    private const REVIEWS_SHOWN = 3;

    /** A search box is not a place to accept an essay. */
    private const MAX_TERM_LENGTH = 100;

    // --- THE MARKETPLACE ---
    public function index(Request $request): View
    {
        // The filter bar shows every category whatever is selected, so this
        // one query serves both the tabs and the lookup below.
        $categories = Category::orderBy('categoryName')->get();

        $searchInput = $request->query('q', '');
        $categoryInput = $request->query('category', '');
        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, self::MAX_TERM_LENGTH) : '';
        $slug = is_string($categoryInput) ? trim($categoryInput) : '';

        // An unknown slug means no filter rather than a 404. A stale bookmark
        // or a mistyped url should land on the marketplace, not an error page.
        $activeCategory = $slug === '' ? null : $categories->firstWhere('categorySlug', $slug);

        $items = Item::query()
            ->available()

            /*
             | Eager loading. Without it, a page of six cards runs one query
             | for the items and then three more per card - category,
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
                    ->withAvg('reviews', 'reviewRating')
                    ->withCount('reviews'),
                'seller.user',
            ])
            ->withCount('options')

            // when() only applies the scope if the condition holds, so the
            // unfiltered marketplace and a filtered one are the same code path.
            ->when($activeCategory, fn ($query, $category) => $query->inCategory($category->categoryID))
            ->when($term !== '', fn ($query) => $query->search($term))

            // The domain tables carry no created_at, so there is no timestamp
            // to sort on. id descending is insertion order, which is newest
            // first for an auto-increment key.
            ->orderByDesc('itemID')

            ->paginate(self::PER_PAGE)

            // Carries ?category= and ?q= onto the page 2 links. Without it,
            // paging through a filtered list silently drops the filter.
            ->withQueryString();

        return view('items.index', [
            'items'       => $items,
            'categories'     => $categories,
            'activeCategory' => $activeCategory,
            'term'           => $term,
        ]);
    }

    // --- ONE ITEM IN FULL ---
    public function show(Item $item): View
    {
        // Administrative removal means the content is no longer public even
        // when somebody still has its old URL. Historical orders keep the row.
        abort_if($item->isRemovedByAdmin(), 404);

        /*
         | A withdrawn item is still shown, with the order form replaced by
         | a notice. Returning 404 would claim the item does not exist, when
         | in fact it does and its seller has simply paused it — a shared link
         | should explain that rather than look broken.
         */

        // load() is with() for a model already fetched. Route model binding
        // has resolved the item before this method runs.
        $item->load([
            'category',
            'seller' => fn ($query) => $query
                ->withAvg('reviews', 'reviewRating')
                ->withCount('reviews'),
            'seller.user',
            'options',
        ]);

        /*
         | Only this item's reviews (15 Dec 2026). Reviews of the seller's other
         | items are not shown on this page, so a review is always about the
         | item it sits under. Seller::reviews() already hides admin-removed
         | reviews; the join through orders lets us filter on orders.itemID.
         */
        $forThisItem = fn () => $item->seller->reviews()->where('orders.itemID', $item->itemID);

        return view('items.show', [
            'item' => $item,
            'itemReviews' => $forThisItem()
                ->with('order.buyer.user')
                ->orderByDesc('reviewDate')
                ->orderByDesc('reviews.reviewID')
                ->limit(self::REVIEWS_SHOWN)
                ->get(),
            'itemReviewCount' => $forThisItem()->count(),
            'itemRating' => $forThisItem()->avg('reviewRating'),
        ]);
    }
}
