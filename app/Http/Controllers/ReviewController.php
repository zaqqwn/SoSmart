<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/** UC11 Leave Review — one final review from the order's buyer. */
class ReviewController extends Controller
{
    // --- STORE THE COMPLETED ORDER'S ONE REVIEW ---
    public function store(Request $request, int $order): RedirectResponse
    {
        $order = $this->findOwnOrder($request, $order);

        $validated = $request->validate(
            [
                'rating'      => ['required', 'integer', 'between:1,5'],
                'review_text' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'rating.required'     => 'Choose a rating from 1 to 5 stars.',
                'rating.integer'      => 'Choose a whole-star rating.',
                'rating.between'      => 'Choose a rating from 1 to 5 stars.',
                'review_text.max'     => 'Keep your review under 1,000 characters.',
            ]
        );

        try {
            $order->leaveReview(
                (int) $validated['rating'],
                $validated['review_text'] ?? null
            );
        } catch (RuntimeException $exception) {
            return redirect()
                ->route('orders.show', $order)
                ->with('problem', $exception->getMessage());
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Review submitted. Thank you for helping other students choose confidently.');
    }

    // --- OWNERSHIP HELPERS ---
    private function findOwnOrder(Request $request, int $id): Order
    {
        $buyer = $this->studentOrFail($request)->buyer;
        abort_if($buyer === null, 404);

        return $buyer->orders()->findOrFail($id);
    }

    private function studentOrFail(Request $request): Student
    {
        $student = $request->user()->student;
        abort_if($student === null, 403, 'Only student buyers can leave reviews.');

        return $student;
    }
}
