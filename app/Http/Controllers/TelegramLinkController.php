<?php

namespace App\Http\Controllers;

use App\Exceptions\TelegramUnavailable;
use App\Services\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Connect Telegram (19 December 2026). Required before a student can use the
 * marketplace, because the SoSmart bot is how they hear about their orders.
 * EnsureStudentIsSetUp sends every student without a linked chat here.
 */
class TelegramLinkController extends Controller
{
    public const WELCOME = "🎉 TELEGRAM CONNECTED\nSoSmart is now linked to this chat.\nYour order and request updates will come here.";

    public const TEST = "🔔 TEST MESSAGE\nNotifications are working.\nYou're all set.";

    public function __construct(private readonly Telegram $telegram) {}

    // --- THE CONNECT PAGE ---
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin() || $user->telegramChatID !== null) {
            return redirect()->route('browse');
        }

        // One code per student, reused while it lasts, so reloading the page
        // does not invalidate the link they may already have opened.
        $code = Cache::remember(
            self::codeKey($user->userID),
            now()->addMinutes(Telegram::CODE_TTL_MINUTES),
            fn () => Str::random(32),
        );

        return view('setup.telegram', [
            'linkUrl'     => $this->telegram->linkUrl($code),
            'botUsername' => config('services.telegram.username'),
        ]);
    }

    // --- "I'VE PRESSED START" ---
    public function check(Request $request): RedirectResponse
    {
        $user = $request->user();
        $code = Cache::get(self::codeKey($user->userID));

        if ($code === null) {
            // The code ran out while the page sat open. A fresh one is issued.
            return redirect()->route('setup.telegram')
                ->withErrors(['telegram' => 'That link expired. Open the bot again with the new button.']);
        }

        try {
            $chatId = $this->telegram->chatIdForCode($code);
        } catch (TelegramUnavailable) {
            throw ValidationException::withMessages(['telegram' => "Couldn't reach Telegram. Try again."]);
        }

        if ($chatId === null) {
            throw ValidationException::withMessages([
                'telegram' => "We haven't seen your Start yet. Open the bot, tap Start, then try again.",
            ]);
        }

        // Not mass assignable: only this flow and the demo command set it.
        $user->forceFill(['telegramChatID' => $chatId])->save();
        Cache::forget(self::codeKey($user->userID));

        $this->telegram->send($user, self::WELCOME);

        // Chose Sell or Both at registration: the DuitNow QR comes next.
        $seller = $user->student?->seller;
        $next = $seller !== null && $seller->qrCodePath === null ? 'setup.selling' : 'browse';

        return redirect()->route($next)->with('status', 'Telegram connected. SoSmart will message you there.');
    }

    // --- PROFILE: SEND A TEST MESSAGE ---
    public function test(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($this->telegram->send($user, self::TEST)) {
            return back()->with('status', 'Test message sent. Check Telegram.');
        }

        if ($user->fresh()->telegramChatID === null) {
            return redirect()->route('setup.telegram')
                ->withErrors(['telegram' => 'The SoSmart bot can no longer message you. Connect Telegram again.']);
        }

        return back()->with('problem', "Couldn't reach Telegram. Try again.");
    }

    private static function codeKey(int $userId): string
    {
        return 'telegram-link:'.$userId;
    }
}
