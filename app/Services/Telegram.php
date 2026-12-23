<?php

namespace App\Services;

use App\Exceptions\TelegramUnavailable;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * The SoSmart Telegram bot (19 December 2026). One-way: it only sends.
 *
 * Linking works without a webhook, so it runs on Laragon with no public URL:
 *   1. the student opens t.me/<bot>?start=<code> and taps Start;
 *   2. Telegram queues that "/start <code>" message for the bot;
 *   3. the student taps "I've pressed Start" and chatIdForCode() reads the
 *      queue with getUpdates, finds the code and returns the chat id.
 *
 * Telegram hands each queued message out until the bot confirms it (by asking
 * for the next offset). So every code read is cached, and a student whose
 * Start was read during someone else's check still links on their own check.
 */
class Telegram
{
    /** Minutes a link code (and a Start seen for it) stays usable. */
    public const CODE_TTL_MINUTES = 10;

    private const OFFSET_KEY = 'telegram-offset';

    public function linkUrl(string $code): string
    {
        return 'https://t.me/'.config('services.telegram.username').'?start='.$code;
    }

    /**
     * The chat that sent "/start <code>", or null if that Start has not arrived.
     *
     * @throws TelegramUnavailable when Telegram cannot be reached
     */
    public function chatIdForCode(string $code): ?string
    {
        $offset = Cache::get(self::OFFSET_KEY);

        $response = $this->call('getUpdates', array_filter([
            'offset'          => $offset,
            'allowed_updates' => json_encode(['message']),
        ], fn ($value) => $value !== null), get: true);

        if (! $response->successful()) {
            throw new TelegramUnavailable("getUpdates answered {$response->status()}.");
        }

        foreach ($response->json('result', []) as $update) {
            $text   = $update['message']['text'] ?? '';
            $chatId = $update['message']['chat']['id'] ?? null;

            if ($chatId !== null && preg_match('/^\/start ([A-Za-z0-9]{32})$/', $text, $match) === 1) {
                Cache::put(self::startKey($match[1]), (string) $chatId, now()->addMinutes(self::CODE_TTL_MINUTES));
            }

            // Asking from the next id on the following call confirms this one.
            Cache::forever(self::OFFSET_KEY, max((int) $offset, $update['update_id'] + 1));
            $offset = Cache::get(self::OFFSET_KEY);
        }

        return Cache::get(self::startKey($code));
    }

    /**
     * Send a message to a linked user. False when it was not delivered.
     *
     * A 403 means the student blocked the bot or deleted the chat. The chat id
     * is then useless, so it is cleared and the student is asked to link again.
     */
    public function send(User $user, string $text): bool
    {
        if ($user->telegramChatID === null) {
            return false;
        }

        try {
            $response = $this->call('sendMessage', [
                'chat_id' => $user->telegramChatID,
                'text'    => $text,
            ]);
        } catch (TelegramUnavailable $e) {
            Log::warning('Telegram message not sent', ['userID' => $user->userID, 'reason' => $e->getMessage()]);

            return false;
        }

        if ($response->status() === 403) {
            $user->forceFill(['telegramChatID' => null])->save();

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Telegram message refused', ['userID' => $user->userID, 'status' => $response->status()]);

            return false;
        }

        return true;
    }

    /**
     * One Bot API call. A 4xx answer is returned for the caller to read; no
     * answer at all, a 5xx, or a missing token is TelegramUnavailable.
     */
    private function call(string $method, array $data, bool $get = false): Response
    {
        $token = config('services.telegram.token');

        if (empty($token)) {
            throw new TelegramUnavailable('TELEGRAM_BOT_TOKEN is not set.');
        }

        $url = "https://api.telegram.org/bot{$token}/{$method}";

        try {
            $response = $get ? $this->http()->get($url, $data) : $this->http()->post($url, $data);
        } catch (ConnectionException $e) {
            // The URL carries the token, and messages end up in logs.
            throw new TelegramUnavailable(str_replace($token, '***', $e->getMessage()));
        }

        if ($response->serverError()) {
            throw new TelegramUnavailable("Telegram answered {$response->status()}.");
        }

        return $response;
    }

    private function http(): PendingRequest
    {
        return Http::timeout(10)->connectTimeout(5)->acceptJson();
    }

    private static function startKey(string $code): string
    {
        return 'telegram-start:'.$code;
    }
}
