<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The required Telegram link (19 December 2026): a student cannot use the
 * marketplace until the SoSmart bot can message them.
 */
class TelegramLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.required' => true,
            'services.telegram.token'    => 'TEST-TOKEN',
            'services.telegram.username' => 'SoSmartTestBot',
        ]);
    }

    private function student(string $matric = '2021456789', ?string $chatId = null): User
    {
        $user = User::create([
            'userName'  => 'Aina Sofea',
            'userEmail' => $matric.'@student.uitm.edu.my',
            'userPass'  => 'secret1234',
        ]);
        $user->accountStatus  = 'verified';
        $user->userVerifiedAt = now();
        $user->telegramChatID = $chatId;
        $user->save();
        $user->student()->create(['matricNo' => $matric])->buyer()->create([]);

        return $user->fresh();
    }

    private function admin(): User
    {
        $admin = User::create(['userName' => 'Encik Rahman', 'userEmail' => 'rahman@uitm.edu.my', 'userPass' => 'secret1234']);
        $admin->role           = 'admin';
        $admin->accountStatus  = 'verified';
        $admin->userVerifiedAt = now();
        $admin->save();
        $admin->admin()->create(['staffID' => 'STAFF001']);

        return $admin;
    }

    /** Opens the Connect page and returns the one-time code it issued. */
    private function codeFor(User $user): string
    {
        $this->actingAs($user)->get('/setup/telegram')->assertOk();

        return Cache::get('telegram-link:'.$user->userID);
    }

    private static function updates(array $starts): array
    {
        $result = [];
        foreach ($starts as $i => [$code, $chat]) {
            $result[] = [
                'update_id' => 100 + $i,
                'message'   => ['message_id' => $i + 1, 'chat' => ['id' => $chat, 'type' => 'private'], 'text' => '/start '.$code],
            ];
        }

        return ['ok' => true, 'result' => $result];
    }

    public function test_unlinked_student_is_sent_to_connect_page(): void
    {
        $this->actingAs($this->student())->get('/browse')->assertRedirect('/setup/telegram');
    }

    public function test_linked_student_is_not_gated(): void
    {
        $this->actingAs($this->student(chatId: '555'))->get('/browse')->assertOk();
    }

    public function test_admin_is_not_gated(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_connect_page_links_to_the_bot_with_the_code(): void
    {
        $user = $this->student();
        $code = $this->codeFor($user);

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{32}$/', $code);
        $this->get('/setup/telegram')->assertSee('https://t.me/SoSmartTestBot?start='.$code, false);
    }

    public function test_check_links_chat_and_sends_welcome(): void
    {
        $user = $this->student();
        $code = $this->codeFor($user);

        Http::fake([
            '*/getUpdates*'  => Http::response(self::updates([[$code, 555]])),
            '*/sendMessage' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->post('/setup/telegram/check')->assertRedirect('/browse');

        $this->assertSame('555', $user->fresh()->telegramChatID);
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/botTEST-TOKEN/sendMessage')
            && $r['chat_id'] === '555'
            && $r['text'] === "🎉 TELEGRAM CONNECTED\nSoSmart is now linked to this chat.\nYour order and request updates will come here.");
        $this->get('/browse')->assertOk();
    }

    public function test_check_without_start_shows_message(): void
    {
        $user = $this->student();
        $this->codeFor($user);

        Http::fake(['*/getUpdates*' => Http::response(['ok' => true, 'result' => []])]);

        $this->from('/setup/telegram')->post('/setup/telegram/check')
            ->assertRedirect('/setup/telegram')
            ->assertSessionHasErrors(['telegram' => "We haven't seen your Start yet. Open the bot, tap Start, then try again."]);

        $this->assertNull($user->fresh()->telegramChatID);
    }

    public function test_codes_of_other_students_are_kept_for_their_check(): void
    {
        $aina  = $this->student('2021456789');
        $arif  = $this->student('2022998877');
        $codeA = $this->codeFor($aina);
        $codeB = $this->codeFor($arif);

        // Both pressed Start before either checked. Telegram hands each update
        // out once, so the first check must remember Arif's for later.
        Http::fake([
            '*/getUpdates*'  => Http::sequence()
                ->push(self::updates([[$codeA, 111], [$codeB, 222]]))
                ->push(['ok' => true, 'result' => []]),
            '*/sendMessage' => Http::response(['ok' => true, 'result' => []]),
        ]);

        $this->actingAs($aina)->post('/setup/telegram/check')->assertRedirect('/browse');
        $this->actingAs($arif)->post('/setup/telegram/check')->assertRedirect('/browse');

        $this->assertSame('111', $aina->fresh()->telegramChatID);
        $this->assertSame('222', $arif->fresh()->telegramChatID);
    }

    public function test_the_next_poll_confirms_updates_already_read(): void
    {
        $user = $this->student();
        $this->codeFor($user);

        Http::fake(['*/getUpdates*' => Http::response(self::updates([['someone-else', 9]]))]);
        $this->post('/setup/telegram/check');
        $this->post('/setup/telegram/check');

        // update_id 100 was read, so the second call asks from 101 onwards.
        Http::assertSent(fn (HttpRequest $r) => str_contains($r->url(), '/getUpdates') && ($r['offset'] ?? null) == 101);
    }

    public function test_telegram_down_shows_message(): void
    {
        $user = $this->student();
        $this->codeFor($user);

        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->from('/setup/telegram')->post('/setup/telegram/check')
            ->assertRedirect('/setup/telegram')
            ->assertSessionHasErrors(['telegram' => "Couldn't reach Telegram. Try again."]);

        $this->assertNull($user->fresh()->telegramChatID);
    }

    public function test_profile_test_message_is_sent(): void
    {
        $user = $this->student(chatId: '555');

        Http::fake(['*/sendMessage' => Http::response(['ok' => true, 'result' => []])]);

        $this->actingAs($user)->from('/profile')->post('/profile/telegram/test')
            ->assertRedirect('/profile')
            ->assertSessionHas('status');

        Http::assertSent(fn (HttpRequest $r) => $r['chat_id'] === '555'
            && $r['text'] === "🔔 TEST MESSAGE\nNotifications are working.\nYou're all set.");
    }

    public function test_blocked_bot_clears_chat_id(): void
    {
        $user = $this->student(chatId: '555');

        Http::fake(['*/sendMessage' => Http::response(
            ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403
        )]);

        $this->actingAs($user)->from('/profile')->post('/profile/telegram/test')->assertRedirect();

        $this->assertNull($user->fresh()->telegramChatID);
        $this->get('/browse')->assertRedirect('/setup/telegram');
    }

    public function test_profile_shows_telegram_connected(): void
    {
        $this->actingAs($this->student(chatId: '555'))->get('/profile')
            ->assertOk()
            ->assertSee('Telegram connected')
            ->assertSee('Send test message');
    }

    public function test_link_demo_command_links_all_students(): void
    {
        $aina = $this->student('2021456789');
        $arif = $this->student('2022998877');
        $admin = $this->admin();

        $this->artisan('sosmart:link-demo-telegram', ['chatID' => '777'])->assertSuccessful();

        $this->assertSame('777', $aina->fresh()->telegramChatID);
        $this->assertSame('777', $arif->fresh()->telegramChatID);
        $this->assertNull($admin->fresh()->telegramChatID);
    }

    public function test_link_demo_command_can_copy_from_a_linked_student(): void
    {
        $this->student('2021456789', '888');
        $arif = $this->student('2022998877');

        $this->artisan('sosmart:link-demo-telegram', ['--from' => '2021456789'])->assertSuccessful();

        $this->assertSame('888', $arif->fresh()->telegramChatID);
    }

    public function test_gate_is_off_when_not_required(): void
    {
        config(['services.telegram.required' => false]);

        $this->actingAs($this->student())->get('/browse')->assertOk();
    }
}
