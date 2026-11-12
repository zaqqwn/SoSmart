<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** UC28 View Order and Payment — read-only order and payment oversight. */
class TransactionController extends Controller
{
    private const PER_PAGE = 15;

    private const ORDER_STATUSES = [
        'pending', 'accepted', 'in_progress', 'delivered', 'completed', 'cancelled',
    ];

    private const PAYMENT_STATUSES = ['none', 'pending', 'verified', 'rejected'];

    public function index(Request $request): View
    {
        $statusInput = $request->query('status', 'all');
        $paymentInput = $request->query('payment', 'all');
        $sourceInput = $request->query('source', 'all');
        $searchInput = $request->query('q', '');

        $status = is_string($statusInput) && in_array($statusInput, self::ORDER_STATUSES, true)
            ? $statusInput
            : 'all';
        $payment = is_string($paymentInput) && in_array($paymentInput, self::PAYMENT_STATUSES, true)
            ? $paymentInput
            : 'all';
        $source = is_string($sourceInput) && in_array($sourceInput, ['listing', 'urgent-request'], true)
            ? $sourceInput
            : 'all';
        $term = is_string($searchInput) ? mb_substr(trim($searchInput), 0, 100) : '';

        $orders = Order::query()
            ->with(['buyer.user', 'seller.user', 'listing.category', 'urgentRequest.category', 'payment'])
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($payment === 'none', fn (Builder $query) => $query->whereDoesntHave('payment'))
            ->when($payment !== 'all' && $payment !== 'none', fn (Builder $query) => $query
                ->whereHas('payment', fn (Builder $paymentQuery) => $paymentQuery
                    ->where('status', $payment)))
            ->when($source === 'listing', fn (Builder $query) => $query->whereNotNull('listing_id'))
            ->when($source === 'urgent-request', fn (Builder $query) => $query->whereNotNull('urgent_request_id'))
            ->when($term !== '', fn (Builder $query) => $this->applySearch($query, $term))
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $statusCounts = array_fill_keys(self::ORDER_STATUSES, 0);
        foreach (Order::query()->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->get() as $row) {
            $statusCounts[$row->status] = (int) $row->aggregate;
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'statusFilter' => $status,
            'paymentFilter' => $payment,
            'sourceFilter' => $source,
            'term' => $term,
            'summary' => [
                'orders' => Order::count(),
                'order_value' => $this->orderValue(),
                'verified' => Payment::where('status', 'verified')->count(),
                'pending' => Payment::where('status', 'pending')->count(),
                'rejected' => Payment::where('status', 'rejected')->count(),
                'status_counts' => $statusCounts,
            ],
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'buyer.user.student',
            'seller.user.student',
            'listing.category',
            'urgentRequest.category',
            'payment',
            'review',
        ]);

        return view('admin.orders.show', ['order' => $order]);
    }

    private function applySearch(Builder $query, string $term): void
    {
        $numericId = ltrim($term, '#');

        $query->where(function (Builder $match) use ($term, $numericId) {
            if ($numericId !== '' && ctype_digit($numericId)) {
                $match->orWhere('id', (int) $numericId);
            }

            $match->orWhereHas('buyer.user', fn (Builder $user) => $user
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%"))
                ->orWhereHas('buyer.student', fn (Builder $student) => $student
                    ->where('matric_no', 'like', "%{$term}%"))
                ->orWhereHas('seller.user', fn (Builder $user) => $user
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"))
                ->orWhereHas('seller.student', fn (Builder $student) => $student
                    ->where('matric_no', 'like', "%{$term}%"))
                ->orWhereHas('listing', fn (Builder $listing) => $listing
                    ->where('title', 'like', "%{$term}%"))
                ->orWhereHas('urgentRequest.category', fn (Builder $category) => $category
                    ->where('name', 'like', "%{$term}%"));
        });
    }

    /** Total of non-cancelled orders, not platform revenue or money held by SoSmart. */
    private function orderValue(): string
    {
        $value = Order::query()
            ->where('status', '!=', 'cancelled')
            ->selectRaw('COALESCE(SUM(quantity * agreed_price), 0) AS total_value')
            ->value('total_value');

        return bcadd((string) $value, '0', 2);
    }
}
