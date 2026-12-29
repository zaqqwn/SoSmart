<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UrgentRequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Item;
use App\Models\Order;
use App\Models\UrgentRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * UC25 View Dashboard — system-wide activity overview.
 *
 * Four headline numbers, the top three sellers and products, and three small
 * charts. Every figure is read from the live tables on each visit; nothing is
 * cached or stored, so it can never disagree with the screens it summarises.
 */
class DashboardController extends Controller
{
    /** Order statuses in lifecycle order, with the label and colour the donut uses. */
    private const STATUSES = [
        'pending'     => ['Pending', '#f2b84b'],
        'accepted'    => ['Accepted', '#8f7ad6'],
        'in_progress' => ['In progress', '#4b2a86'],
        'delivered'   => ['Delivered', '#3b8fd6'],
        'completed'   => ['Completed', '#1f8a5b'],
        'cancelled'   => ['Cancelled', '#c9c2d6'],
    ];

    private const CHART_DAYS = 14;

    public function index(): View
    {
        $liveItems = Item::query()->whereNull('itemDeletedAt');
        $completed = Order::query()->where('orderStatus', 'completed');

        return view('admin.dashboard', [
            'stats' => [
                'users' => User::count(),
                'students' => User::where('role', 'student')->count(),
                'admins' => User::where('role', 'admin')->count(),
                'items' => (clone $liveItems)->count(),
                'available_items' => Item::available()->count(),
                'orders' => Order::count(),
                'open_orders' => Order::whereIn('orderStatus', ['pending', 'accepted', 'in_progress', 'delivered'])->count(),
                'transactions' => (clone $completed)->count(),
                'transaction_value' => $this->money((clone $completed)->selectRaw('COALESCE(SUM(orderQuantity * agreedPrice), 0) AS v')->value('v')),
                'active_urgent_requests' => UrgentRequest::withStatus(UrgentRequestStatus::Active)->count(),
            ],
            'topSellers' => $this->topSellers(),
            'topItems' => $this->topItems(),
            'ordersByDay' => $this->ordersByDay(),
            'ordersByStatus' => $this->ordersByStatus(),
            'itemsByCategory' => $this->itemsByCategory(),
            'recentOrders' => Order::query()
                ->with(['buyer.user', 'seller.user', 'item', 'urgentRequest.category', 'payment'])
                ->orderByDesc('orderDate')
                ->orderByDesc('orderID')
                ->limit(6)
                ->get(),
            'recentUrgentRequests' => UrgentRequest::query()
                ->with(['buyer.user', 'category'])
                ->orderByDesc('urgentReqID')
                ->limit(5)
                ->get(),
        ]);
    }

    /** Highest average of visible reviews first; more reviews breaks a tie. */
    private function topSellers()
    {
        return DB::table('reviews')
            ->join('orders', 'orders.orderID', '=', 'reviews.orderID')
            ->join('users', 'users.userID', '=', 'orders.sellerID')
            ->where('reviews.reviewStatus', 'visible')
            ->groupBy('orders.sellerID', 'users.userName')
            ->selectRaw('orders.sellerID AS sellerID, users.userName AS name, AVG(reviews.reviewRating) AS rating, COUNT(*) AS reviews')
            ->orderByDesc('rating')
            ->orderByDesc('reviews')
            ->orderBy('users.userName')
            ->limit(3)
            ->get()
            ->map(fn ($r) => (object) ['name' => $r->name, 'rating' => round((float) $r->rating, 1), 'reviews' => (int) $r->reviews]);
    }

    /** Most completed purchases first. Urgent-request orders have no item, so they are not counted. */
    private function topItems()
    {
        $rows = DB::table('orders')
            ->where('orderStatus', 'completed')
            ->whereNotNull('itemID')
            ->groupBy('itemID')
            ->selectRaw('itemID, COUNT(*) AS purchases, SUM(orderQuantity) AS units')
            ->orderByDesc('purchases')
            ->orderByDesc('units')
            ->orderBy('itemID')
            ->limit(3)
            ->get();
        $items = Item::with(['seller.user', 'category'])->whereIn('itemID', $rows->pluck('itemID'))->get()->keyBy('itemID');

        return $rows->map(fn ($r) => (object) [
            'item' => $items[$r->itemID] ?? null,
            'purchases' => (int) $r->purchases,
        ])->filter(fn ($r) => $r->item);
    }

    /** One bar per day for the last two weeks, including days with no orders. */
    private function ordersByDay(): array
    {
        $from = Carbon::today()->subDays(self::CHART_DAYS - 1);
        $counts = Order::query()
            ->where('orderDate', '>=', $from)
            ->selectRaw('DATE(orderDate) AS d, COUNT(*) AS n')
            ->groupBy('d')
            ->pluck('n', 'd');

        $days = [];
        for ($i = 0; $i < self::CHART_DAYS; $i++) {
            $date = $from->copy()->addDays($i);
            $days[] = ['label' => $date->format('j M'), 'short' => $date->format('j'), 'count' => (int) ($counts[$date->toDateString()] ?? 0)];
        }
        $max = max(1, ...array_column($days, 'count'));

        return ['days' => $days, 'max' => $max, 'total' => array_sum(array_column($days, 'count'))];
    }

    /** Slices for the donut, as conic-gradient stops (CSS only, no chart library). */
    private function ordersByStatus(): array
    {
        $counts = Order::query()->selectRaw('orderStatus, COUNT(*) AS n')->groupBy('orderStatus')->pluck('n', 'orderStatus');
        $total = (int) $counts->sum();
        $slices = [];
        $start = 0.0;
        foreach (self::STATUSES as $key => [$label, $colour]) {
            $n = (int) ($counts[$key] ?? 0);
            $share = $total ? $n / $total * 100 : 0;
            $slices[] = ['label' => $label, 'colour' => $colour, 'count' => $n, 'from' => round($start, 2), 'to' => round($start + $share, 2)];
            $start += $share;
        }
        $gradient = $total
            ? implode(', ', array_map(fn ($s) => "{$s['colour']} {$s['from']}% {$s['to']}%", array_filter($slices, fn ($s) => $s['count'] > 0)))
            : '#ece6f5 0% 100%';

        return ['slices' => $slices, 'total' => $total, 'gradient' => $gradient];
    }

    /** Live (not deleted) items per category, in the category's own colour pair. */
    private function itemsByCategory()
    {
        $counts = Item::query()->whereNull('itemDeletedAt')->selectRaw('categoryID, COUNT(*) AS n')->groupBy('categoryID')->pluck('n', 'categoryID');
        $rows = Category::orderBy('categoryName')->get()->map(fn ($c) => (object) [
            'name' => $c->categoryName,
            'icon' => $c->categoryIcon,
            'count' => (int) ($counts[$c->categoryID] ?? 0),
        ]);
        $max = max(1, (int) $rows->max('count'));

        return ['rows' => $rows, 'max' => $max];
    }

    /** MySQL performs exact DECIMAL arithmetic; BCMath normalises two decimals. */
    private function money($value): string
    {
        return bcadd((string) ($value ?? 0), '0', 2);
    }
}
