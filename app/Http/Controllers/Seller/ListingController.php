<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Seller;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * UC11 Manage Listing — create, edit, delete and toggle availability.
 *
 * Separate from App\Http\Controllers\ListingController, which is the public
 * browse side. Same table, opposite audience: that one reads every seller's
 * listings, this one writes and only ever touches your own rows.
 */
class ListingController extends Controller
{
    /** listings.price is DECIMAL(8,2); this is the sensible campus ceiling. */
    private const MAX_PRICE = 9999.99;

    private const MAX_IMAGE_KILOBYTES = 2048;

    /*
    |--------------------------------------------------------------------------
    | The seller's own listings
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        // A read, so the seller row is not created here. A student who has
        // never listed anything simply has nothing to show.
        $seller = $this->studentOrFail($request)->seller;

        $listings = $seller === null
            ? collect()
            : $seller->listings()->with('category')->withCount('orders')->orderByDesc('id')->get();

        return view('selling.index', [
            'seller'   => $seller,
            'listings' => $listings,
            // For the badge on the Incoming orders tab.
            'actionCount' => $seller === null
                ? 0
                : $seller->orders()->needsSellerAction()->count(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create
    |--------------------------------------------------------------------------
    */

    public function create(Request $request): View|RedirectResponse
    {
        $seller = $this->sellerWithQr($request);

        // Not a seller with a QR yet — send them to fetch one first.
        if (! $seller instanceof Seller) {
            return $seller;
        }

        return view('selling.create', [
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $seller = $this->sellerWithQr($request);

        if (! $seller instanceof Seller) {
            return $seller;
        }

        $validated = $this->validateListing($request);

        // Created THROUGH the seller relation, so seller_id comes from the
        // signed-in user and can never arrive in the request.
        $listing = $seller->listings()->create($this->attributes($validated, $request));

        return redirect()
            ->route('selling.index')
            ->with('status', '"'.$listing->title.'" is live on the marketplace.');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function edit(Request $request, int $listing): View|RedirectResponse
    {
        $listing = $this->ownListing($request, $listing);

        if ($listing->isRemovedByAdmin()) {
            return redirect()->route('selling.index')
                ->with('problem', 'An administrator removed this listing, so it cannot be edited.');
        }

        return view('selling.edit', [
            'listing'    => $listing,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, int $listing): RedirectResponse
    {
        $listing = $this->ownListing($request, $listing);

        if ($listing->isRemovedByAdmin()) {
            return redirect()->route('selling.index')
                ->with('problem', 'An administrator removed this listing, so it cannot be edited.');
        }

        $validated = $this->validateListing($request);

        $attributes = $this->attributes($validated, $request);

        $oldPath = $listing->image_path;
        try {
            $listing->update($attributes);
        } catch (Throwable $e) {
            if (isset($attributes['image_path'])) {
                Storage::disk('public')->delete($attributes['image_path']);
            }
            throw $e;
        }
        if (isset($attributes['image_path']) && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('selling.index')
            ->with('status', '"'.$listing->title.'" has been updated.');
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle and delete
    |--------------------------------------------------------------------------
    */

    /**
     * Pause or resume one listing. This is availability_status on the listing
     * itself — nothing to do with sellers.is_available, which governs only
     * emergency broadcast targeting.
     */
    public function toggle(Request $request, int $listing): RedirectResponse
    {
        $listing = $this->ownListing($request, $listing);

        if ($listing->isRemovedByAdmin()) {
            return back()->with('problem', 'An administrator removed this listing. You cannot republish it.');
        }

        $listing->isAvailable() ? $listing->markUnavailable() : $listing->markAvailable();

        return back()->with('status', $listing->isAvailable()
            ? '"'.$listing->title.'" is back on the marketplace.'
            : '"'.$listing->title.'" is paused and no longer orderable.');
    }

    public function destroy(Request $request, int $listing): RedirectResponse
    {
        $listing = $this->ownListing($request, $listing);

        if ($listing->isRemovedByAdmin()) {
            return back()->with('problem', 'An administrator removed this listing. It is retained for moderation and order history.');
        }

        /*
         | orders.listing_id is a RESTRICT foreign key, so the database would
         | refuse this anyway — an order must keep pointing at what was bought.
         | Checking here turns a 500 into an explanation, and points at the
         | thing the seller actually wants, which is to stop selling it.
         */
        if ($listing->orders()->exists()) {
            return back()->with('problem',
                'That listing has orders against it, so it cannot be deleted. Pause it instead — '
                .'the orders keep their record of what was bought.');
        }

        $title = $listing->title;

        try {
            $listing->delete();
        } catch (QueryException $e) {
            // An order may have been placed since the exists() check above.
            if ((int) ($e->errorInfo[1] ?? 0) !== 1451) {
                throw $e;
            }
            return back()->with('problem', 'That listing now has an order. Pause it instead.');
        }
        if ($listing->image_path) {
            Storage::disk('public')->delete($listing->image_path);
        }

        return back()->with('status', '"'.$title.'" has been deleted.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function validateListing(Request $request): array
    {
        return $request->validate(
            [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'title'       => ['required', 'string', 'max:150'],
                'description' => ['required', 'string', 'max:2000'],
                'price'       => ['required', 'numeric', 'min:0.01', 'max:'.self::MAX_PRICE],
                'price_unit'  => ['nullable', 'string', 'max:30'],
                'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_IMAGE_KILOBYTES],
            ],
            [
                'category_id.required' => 'Choose a category.',
                'category_id.exists'   => 'That is not a category you can list under.',
                'price.min'            => 'A price has to be at least RM0.01.',
                'price.max'            => 'That is above the RM'.number_format(self::MAX_PRICE, 2).' limit for a campus listing.',
                'image.image'          => 'That file is not an image.',
                'image.max'            => 'That photo is larger than 2MB.',
            ]
        );
    }

    /**
     * Turns validated input into columns.
     *
     * availability_status is absent on purpose: a new listing takes the
     * database default, and an existing one keeps whatever the seller set with
     * the pause button. It is never something the form can post.
     */
    private function attributes(array $validated, Request $request): array
    {
        $attributes = [
            'category_id' => $validated['category_id'],
            'title'       => $validated['title'],
            'description' => $validated['description'],
            'price'       => $validated['price'],
            'price_unit'  => $validated['price_unit'] ?? null,
        ];

        // store() generates the filename; the one the browser sent is ignored.
        if ($request->hasFile('image')) {
            $attributes['image_path'] = $request->file('image')->store('listings', 'public');
        }

        return $attributes;
    }

    /** Null only for an administrator, who has no students row. */
    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 403, 'Only student accounts can sell.');

        return $student;
    }

    /**
     * The signed-in seller, or a redirect telling them what is missing.
     *
     * A buyer pays by scanning the seller's DuitNow QR, so a listing published
     * without one could be ordered and then never paid for. The QR is
     * collected in UC04 Manage Profile, which is also where uploading it
     * creates the sellers row — so having a QR and being a seller are the
     * same condition.
     */
    private function sellerWithQr(Request $request): Seller|RedirectResponse
    {
        $seller = $this->studentOrFail($request)->seller;

        if ($seller === null || $seller->qr_code_path === null) {
            return redirect()->route('profile.edit')->with('problem',
                'Add your DuitNow QR before you list anything. Buyers need it to pay you.');
        }

        return $seller;
    }

    /**
     * Loads a listing THROUGH the signed-in seller's own relation, so another
     * seller's listing is simply not found rather than found and then refused.
     */
    private function ownListing(Request $request, int $id): Listing
    {
        $seller = $this->studentOrFail($request)->seller;

        abort_if($seller === null, 404);

        return $seller->listings()->findOrFail($id);
    }
}
