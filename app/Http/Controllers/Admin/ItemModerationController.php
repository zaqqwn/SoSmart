<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * UC09 View Product and Service (Admin side) — index(), show().
 * UC28 Update Product and Service Status — remove(), restore().
 */
class ItemModerationController extends Controller
{
    private const PER_PAGE = 10;

    private const MAX_SEARCH_LENGTH = 100;

    // --- SEARCHABLE ITEM DIRECTORY ---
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

        $items = Item::query()
            ->with(['category', 'seller.user'])
            ->withCount(['orders', 'options'])
            ->when($status === 'available', fn (Builder $query) => $query
                ->where('moderationStatus', 'visible')
                ->where('availabilityStatus', 'available'))
            ->when($status === 'unavailable', fn (Builder $query) => $query
                ->where('moderationStatus', 'visible')
                ->where('availabilityStatus', 'unavailable'))
            ->when($status === 'removed', fn (Builder $query) => $query
                ->where('moderationStatus', 'removed'))
            ->when($categoryId !== null, fn (Builder $query) => $query
                ->where('categoryID', $categoryId))
            ->when($term !== '', function (Builder $query) use ($term) {
                $query->where(function (Builder $match) use ($term) {
                    $match->where('itemTitle', 'like', "%{$term}%")
                        ->orWhere('itemDesc', 'like', "%{$term}%")
                        ->orWhereHas('seller.user', fn (Builder $user) => $user
                            ->where('userName', 'like', "%{$term}%"));
                });
            })
            ->orderByDesc('itemID')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.items.index', [
            'items' => $items,
            'categories' => Category::orderBy('categoryName')->get(),
            'statusFilter' => $status,
            'categoryFilter' => $categoryId,
            'term' => $term,
            'counts' => [
                'all' => Item::count(),
                'available' => Item::where('moderationStatus', 'visible')
                    ->where('availabilityStatus', 'available')->count(),
                'unavailable' => Item::where('moderationStatus', 'visible')
                    ->where('availabilityStatus', 'unavailable')->count(),
                'removed' => Item::where('moderationStatus', 'removed')->count(),
            ],
        ]);
    }

    // --- ONE ITEM WITH ITS OWNER AND ORDER HISTORY ---
    public function show(Item $item): View
    {
        $item->load(['category', 'seller.user', 'options'])->loadCount('orders');

        return view('admin.items.show', [
            'item' => $item,
            // Same rule remove() enforces; here it decides button or notice.
            'removalBlock' => $item->isRemovedByAdmin() ? null : $item->removalBlockReason(),
        ]);
    }

    // --- HIDE CONTENT WHILE PRESERVING TRANSACTION HISTORY ---
    public function remove(Item $item): RedirectResponse
    {
        return $this->changeModerationStatus($item, 'visible', 'removed');
    }

    // --- UNDO A MODERATION MISTAKE ---
    public function restore(Item $item): RedirectResponse
    {
        return $this->changeModerationStatus($item, 'removed', 'visible');
    }

    private function changeModerationStatus(
        Item $item,
        string $expected,
        string $next
    ): RedirectResponse {
        // Returns the reason the change was refused, or null once it is saved.
        $problem = DB::transaction(function () use ($item, $expected, $next) {
            $locked = Item::query()->lockForUpdate()->findOrFail($item->itemID);

            if ($locked->moderationStatus !== $expected) {
                return $next === 'removed'
                    ? 'This item has already been removed.'
                    : 'This item is already visible.';
            }

            if ($next === 'visible') {
                $locked->restoreByAdmin();

                return null;
            }

            // Asked again here, under the row lock, because an order may have
            // been placed after the page hid or showed the Remove button.
            $blocked = $locked->removalBlockReason();
            if ($blocked !== null) {
                return $blocked;
            }

            $locked->removeByAdmin();

            return null;
        });

        if ($problem !== null) {
            return redirect()->route('admin.items.show', $item)->with('problem', $problem);
        }

        $message = $next === 'removed'
            ? 'Item removed from the marketplace. Its order history was preserved.'
            : 'Item restored. The seller\'s own availability setting was preserved.';

        return redirect()->route('admin.items.show', $item)->with('status', $message);
    }
}
