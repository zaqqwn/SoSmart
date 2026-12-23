<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Seller;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

/**
 * UC18 Manage Product and Service — create, view, edit (including pause/resume on
 * the edit page) and soft delete the seller's own items.
 *
 * Separate from App\Http\Controllers\ItemController, which is the public
 * browse side. Same table, opposite audience: that one reads every seller's
 * items, this one writes and only ever touches your own rows.
 */
class ItemController extends Controller
{
    /** items.price is DECIMAL(8,2); this is the sensible campus ceiling. */
    private const MAX_PRICE = 9999.99;

    private const MAX_IMAGE_KILOBYTES = 2048;

    private const MAX_OPTIONS = 10;

    /*
    |--------------------------------------------------------------------------
    | The seller's own items
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        // A read, so the seller row is not created here. A student who has
        // never listed anything simply has nothing to show.
        $seller = $this->studentOrFail($request)->seller;

        $items = $seller === null
            ? collect()
            : $seller->items()
                ->with('category')
                ->withCount(['orders', 'options'])
                ->orderByDesc('itemID')
                ->get();

        return view('selling.index', [
            'seller'   => $seller,
            'items' => $items,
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
            'categories' => Category::orderBy('categoryName')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $seller = $this->sellerWithQr($request);

        if (! $seller instanceof Seller) {
            return $seller;
        }

        $validated = $this->validateItem($request);
        $options = $this->optionAttributes($validated);
        $attributes = $this->attributes($validated, $request, $options);

        // Created THROUGH the seller relation, so sellerID comes from the
        // signed-in user and can never arrive in the request.
        try {
            $item = DB::transaction(function () use ($seller, $attributes, $options) {
                $item = $seller->items()->create($attributes);
                $item->options()->createMany($options);

                return $item;
            });
        } catch (Throwable $exception) {
            if (isset($attributes['itemImage'])) {
                Storage::disk('public')->delete($attributes['itemImage']);
            }

            throw $exception;
        }

        return redirect()
            ->route('selling.index')
            ->with('status', '"'.$item->itemTitle.'" is live on the marketplace.');
    }

    /*
    |--------------------------------------------------------------------------
    | Edit
    |--------------------------------------------------------------------------
    */

    public function edit(Request $request, int $item): View|RedirectResponse
    {
        $item = $this->ownItem($request, $item);

        if ($item->isRemovedByAdmin()) {
            return redirect()->route('selling.index')
                ->with('problem', 'An administrator removed this item, so it cannot be edited.');
        }

        $item->load('options');

        return view('selling.edit', [
            'item'    => $item,
            'categories' => Category::orderBy('categoryName')->get(),
        ]);
    }

    public function update(Request $request, int $item): RedirectResponse
    {
        $item = $this->ownItem($request, $item);

        if ($item->isRemovedByAdmin()) {
            return redirect()->route('selling.index')
                ->with('problem', 'An administrator removed this item, so it cannot be edited.');
        }

        $validated = $this->validateItem($request);
        $options = $this->optionAttributes($validated);

        $attributes = $this->attributes($validated, $request, $options);

        $oldPath = $item->itemImage;
        try {
            DB::transaction(function () use ($item, $attributes, $options) {
                // The item row lock serialises this replacement with a
                // buyer placing an order from one of the current options.
                $locked = Item::query()->whereKey($item->itemID)->lockForUpdate()->firstOrFail();
                $locked->update($attributes);
                $locked->options()->delete();
                $locked->options()->createMany($options);
            });
        } catch (Throwable $exception) {
            if (isset($attributes['itemImage'])) {
                Storage::disk('public')->delete($attributes['itemImage']);
            }

            throw $exception;
        }
        if (isset($attributes['itemImage']) && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        $item->refresh();

        return redirect()
            ->route('selling.index')
            ->with('status', '"'.$item->itemTitle.'" has been updated.');
    }

    /*
    |--------------------------------------------------------------------------
    | Toggle and delete
    |--------------------------------------------------------------------------
    */

    /**
     * Pause or resume one item. This is availabilityStatus on the item
     * itself — nothing to do with sellers.isAvailable, which governs only
     * urgent request targeting.
     */
    public function toggle(Request $request, int $item): RedirectResponse
    {
        $item = $this->ownItem($request, $item);

        if ($item->isRemovedByAdmin()) {
            return back()->with('problem', 'An administrator removed this item. You cannot republish it.');
        }

        $item->isAvailable() ? $item->markUnavailable() : $item->markAvailable();

        return back()->with('status', $item->isAvailable()
            ? '"'.$item->itemTitle.'" is back on the marketplace.'
            : '"'.$item->itemTitle.'" is paused and no longer orderable.');
    }

    /**
     * Soft delete: stamps itemDeletedAt instead of removing the row, so it works
     * even when orders exist. The photo is kept because those orders still
     * show it; the item simply stops appearing anywhere it could be bought.
     */
    public function destroy(Request $request, int $item): RedirectResponse
    {
        $item = $this->ownItem($request, $item);

        if ($item->isRemovedByAdmin()) {
            return back()->with('problem', 'An administrator removed this item. It is retained for moderation and order history.');
        }

        // Lock the row so a buyer checking out at the same moment either
        // finishes first or finds the item gone (Order::fromItem locks it too).
        DB::transaction(function () use ($item) {
            Item::query()->whereKey($item->itemID)->lockForUpdate()->firstOrFail()->delete();
        });

        return redirect()->route('selling.index')
            ->with('status', '"'.$item->itemTitle.'" has been deleted. Orders already placed keep their record.');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    private function validateItem(Request $request): array
    {
        // Older open forms predate the pricing-mode control. Treat them as
        // the original single-price form instead of rejecting a safe update.
        if (! $request->has('pricing_mode')) {
            $request->merge(['pricing_mode' => 'single']);
        }

        $optionInput = $request->input('options');
        if (is_array($optionInput)) {
            foreach ($optionInput as &$option) {
                if (is_array($option) && isset($option['optionName']) && is_string($option['optionName'])) {
                    $option['optionName'] = trim($option['optionName']);
                }
            }
            unset($option);
            $request->merge(['options' => $optionInput]);
        }

        return $request->validate(
            [
                'categoryID' => ['required', 'integer', 'exists:categories,categoryID'],
                'itemTitle'   => ['required', 'string', 'max:150'],
                'itemDesc'    => ['required', 'string', 'max:2000'],
                'pricing_mode' => ['required', 'in:single,options'],
                'itemPrice'   => ['exclude_if:pricing_mode,options', 'required', 'numeric', 'min:0.01', 'max:'.self::MAX_PRICE],
                'itemPriceUnit'  => ['nullable', 'string', 'max:30'],
                'options' => ['exclude_unless:pricing_mode,options', 'required', 'array', 'min:2', 'max:'.self::MAX_OPTIONS],
                'options.*.optionName' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
                'options.*.optionPrice' => ['required', 'numeric', 'min:0.01', 'max:'.self::MAX_PRICE],
                'image'       => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_IMAGE_KILOBYTES],
            ],
            [
                'categoryID.required' => 'Choose a category.',
                'categoryID.exists'   => 'That is not a category you can list under.',
                'pricing_mode.required' => 'Choose whether this item has one price or multiple options.',
                'itemPrice.min'        => 'A price has to be at least RM0.01.',
                'itemPrice.max'        => 'That is above the RM'.number_format(self::MAX_PRICE, 2).' limit for a campus item.',
                'options.required'     => 'Add at least two choices and prices.',
                'options.min'          => 'Add at least two choices so the buyer has something to choose between.',
                'options.max'          => 'An item can have at most '.self::MAX_OPTIONS.' choices.',
                'options.*.optionName.required' => 'Every choice needs a name.',
                'options.*.optionName.distinct' => 'Each choice name must be different.',
                'options.*.optionPrice.required' => 'Every choice needs a price.',
                'options.*.optionPrice.min' => 'Every choice price must be at least RM0.01.',
                'options.*.optionPrice.max' => 'A choice is above the RM'.number_format(self::MAX_PRICE, 2).' limit.',
                'image.image'          => 'That file is not an image.',
                'image.max'            => 'That photo is larger than 2MB.',
            ]
        );
    }

    /**
     * Turns validated input into columns.
     *
     * availabilityStatus is absent on purpose: a new item takes the
     * database default, and an existing one keeps whatever the seller set with
     * the pause button. It is never something the form can post.
     */
    private function attributes(array $validated, Request $request, array $options): array
    {
        $attributes = [
            'categoryID' => $validated['categoryID'],
            'itemTitle'   => $validated['itemTitle'],
            'itemDesc'    => $validated['itemDesc'],
            // Multi-option cards show "From" this minimum. Checkout resolves
            // the exact selected option again from item_options.
            'itemPrice'   => $options === []
                ? $validated['itemPrice']
                : $this->minimumOptionPrice($options),
            'itemPriceUnit'  => $validated['itemPriceUnit'] ?? null,
        ];

        // store() generates the filename; the one the browser sent is ignored.
        if ($request->hasFile('image')) {
            $attributes['itemImage'] = $request->file('image')->store('items', 'public');
        }

        return $attributes;
    }

    /** Only seller-controlled, validated names and prices reach the database. */
    private function optionAttributes(array $validated): array
    {
        if (($validated['pricing_mode'] ?? 'single') !== 'options') {
            return [];
        }

        return array_map(
            fn (array $option) => [
                'optionName' => trim($option['optionName']),
                'optionPrice' => (string) $option['optionPrice'],
            ],
            $validated['options']
        );
    }

    /** Fixed-point comparison keeps values such as 0.10 exact. */
    private function minimumOptionPrice(array $options): string
    {
        $minimum = $options[0]['optionPrice'];

        foreach ($options as $option) {
            if (bccomp($option['optionPrice'], $minimum, 2) < 0) {
                $minimum = $option['optionPrice'];
            }
        }

        return $minimum;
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
     * A buyer pays by scanning the seller's DuitNow QR, so an item published
     * without one could be ordered and then never paid for. The QR is
     * collected in UC06 Upload DuitNow QR, which is also where uploading it
     * creates the sellers row — so having a QR and being a seller are the
     * same condition.
     */
    private function sellerWithQr(Request $request): Seller|RedirectResponse
    {
        $seller = $this->studentOrFail($request)->seller;

        if ($seller === null || $seller->qrCodePath === null) {
            return redirect()->route('profile.edit')->with('problem',
                'Add your DuitNow QR before you list anything. Buyers need it to pay you.');
        }

        if (! $seller->sellerActive) {
            return redirect()->route('profile.edit')->with('problem',
                'Turn on selling in your profile before you list anything.');
        }

        return $seller;
    }

    /**
     * Loads an item THROUGH the signed-in seller's own relation, so another
     * seller's item is simply not found rather than found and then refused.
     */
    private function ownItem(Request $request, int $id): Item
    {
        $seller = $this->studentOrFail($request)->seller;

        abort_if($seller === null, 404);

        return $seller->items()->findOrFail($id);
    }
}
