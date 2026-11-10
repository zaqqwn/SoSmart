<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Broadcast;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/** UC22 View Dashboard — system-wide activity overview. */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'students' => User::where('role', 'student')->count(),
                'available_listings' => Listing::available()->count(),
                'orders' => Order::count(),
                'order_value' => $this->orderValue(
                    Order::query()->where('status', '!=', 'cancelled')
                ),
                'verified_payments' => Payment::where('status', 'verified')->count(),
                'live_broadcasts' => Broadcast::live()->count(),
            ],
            'recentOrders' => Order::query()
                ->with(['buyer.user', 'seller.user', 'listing', 'broadcast.category', 'payment'])
                ->orderByDesc('order_date')
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'recentBroadcasts' => Broadcast::query()
                ->with(['buyer.user', 'category'])
                ->withCount('responses')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ]);
    }

    /** MySQL performs exact DECIMAL arithmetic; BCMath normalises two decimals. */
    private function orderValue(Builder $query): string
    {
        $value = $query
            ->selectRaw('COALESCE(SUM(quantity * agreed_price), 0) AS total_value')
            ->value('total_value');

        return bcadd((string) $value, '0', 2);
    }
}
