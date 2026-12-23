<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Set up selling (19 December 2026): the step after Connect Telegram for a
 * student who chose Sell or Both at registration. A seller needs a DuitNow QR,
 * because buyers pay by scanning it.
 *
 * Sell only: required. EnsureStudentIsSetUp sends them here until they upload
 * a QR or choose to buy instead. Both: offered once, and skippable, because
 * they can already buy.
 */
class SetupSellingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $student = $user->student;

        if ($student === null) {
            return redirect()->route('admin.dashboard');
        }

        // Telegram comes first, the same order the gate checks.
        if (config('services.telegram.required') && $user->telegramChatID === null) {
            return redirect()->route('setup.telegram');
        }

        if ($student->activeSeller() !== null) {
            return redirect()->route('selling.index');
        }

        return view('setup.selling', [
            'canSkip' => $student->activeBuyer() !== null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(ProfileController::qrRules(), ProfileController::qrMessages());

        $seller = $request->user()->student->asSeller();

        if (! $seller->replaceQr($request->file('qr_code'))) {
            return back()->with('problem', 'Your QR was not saved. Choose the image again and upload it.');
        }

        $seller->update(['sellerActive' => true]);

        return redirect()->route('selling.index')
            ->with('status', 'You are set up to sell. Add your first item when you are ready.');
    }

    public function buyInstead(Request $request): RedirectResponse
    {
        $request->user()->student->startBuying();

        return redirect()->route('browse')
            ->with('status', 'You are set up to buy. You can start selling later from your profile.');
    }
}
