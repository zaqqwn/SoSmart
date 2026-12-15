<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 *   UC26 View Users            - index(), show()
 *   UC27 Update Account Status - verify(), suspend(), reactivate()
 */
class UserController extends Controller
{
    private const PER_PAGE = 10;

    private const MAX_SEARCH_LENGTH = 100;

    // --- SEARCHABLE ACCOUNT DIRECTORY ---
    public function index(Request $request): View
    {
        $filterInput = $request->query('status', 'all');
        $searchInput = $request->query('q', '');

        $filter = is_string($filterInput) && in_array(
            $filterInput,
            ['all', 'verified', 'unverified', 'suspended'],
            true
        ) ? $filterInput : 'all';

        $term = is_string($searchInput)
            ? mb_substr(trim($searchInput), 0, self::MAX_SEARCH_LENGTH)
            : '';

        $users = User::query()
            ->with(['student.buyer', 'student.seller', 'admin'])
            ->when($filter !== 'all', fn (Builder $query) => $query->where('accountStatus', $filter))
            ->when($term !== '', function (Builder $query) use ($term) {
                $query->where(function (Builder $match) use ($term) {
                    $match->where('userName', 'like', "%{$term}%")
                        ->orWhere('userEmail', 'like', "%{$term}%")
                        ->orWhereHas('student', fn (Builder $student) => $student
                            ->where('matricNo', 'like', "%{$term}%"))
                        ->orWhereHas('admin', fn (Builder $admin) => $admin
                            ->where('staffID', 'like', "%{$term}%"));
                });
            })
            ->orderBy('userName')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.users.index', [
            'users'  => $users,
            'filter' => $filter,
            'term'   => $term,
            'counts' => [
                'all'        => User::count(),
                'verified'   => User::where('accountStatus', 'verified')->count(),
                'unverified' => User::where('accountStatus', 'unverified')->count(),
                'suspended'  => User::where('accountStatus', 'suspended')->count(),
            ],
        ]);
    }

    // --- ONE ACCOUNT AND ITS ROLE-SPECIFIC DETAILS ---
    public function show(User $user): View
    {
        $user->load(['student.buyer', 'student.seller', 'admin']);

        $buyer = $user->student?->buyer;
        $seller = $user->student?->seller;

        return view('admin.users.show', [
            'managedUser' => $user,
            'student'     => $user->student,
            'buyer'       => $buyer,
            'seller'      => $seller,
            // Same rule suspend() enforces; here it decides button or notice.
            'suspensionBlock' => $user->isStudent() && $user->isVerified()
                ? $user->suspensionBlockReason()
                : null,
            'stats'       => [
                'orders_placed'   => $buyer?->orders()->count() ?? 0,
                'urgentRequests'      => $buyer?->urgentRequests()->count() ?? 0,
                'orders_received' => $seller?->orders()->count() ?? 0,
                'items'        => $seller?->items()->count() ?? 0,
                'reviews'         => $seller?->reviewCount() ?? 0,
                'rating'          => $seller?->averageRating(),
            ],
        ]);
    }

    // --- ADMINISTRATIVE VERIFICATION ---
    public function verify(User $user): RedirectResponse
    {
        return $this->changeStatus(
            $user,
            fn () => $user->verifyByAdmin(),
            'Account verified. The student may now log in.'
        );
    }

    // --- SUSPEND A VERIFIED STUDENT ---
    public function suspend(User $user): RedirectResponse
    {
        return $this->changeStatus(
            $user,
            fn () => $user->suspendByAdmin(),
            'Account suspended. Any active session will end on its next request.'
        );
    }

    // --- RESTORE A SUSPENDED STUDENT ---
    public function reactivate(User $user): RedirectResponse
    {
        return $this->changeStatus(
            $user,
            fn () => $user->reactivateByAdmin(),
            'Account reactivated. The student may log in again.'
        );
    }

    private function changeStatus(User $user, callable $change, string $message): RedirectResponse
    {
        try {
            $change();
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('admin.users.show', $user)
                ->with('problem', $exception->getMessage());
        }

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', $message);
    }
}
