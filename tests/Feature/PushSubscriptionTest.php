<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['webpush.vapid' => ['subject' => 'mailto:test@example.com',
            'publicKey' => 'test-public-key', 'privateKey' => 'never-show-this-private-key']]);
    }

    private function user(string $status = 'verified'): User
    {
        $user = User::factory()->create(['account_status' => $status]);
        return $user;
    }

    private function payload(string $device = 'phone'): array
    {
        return ['endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$device,
            'keys' => ['p256dh' => $this->encode("\x04".str_repeat('a', 64)),
                'auth' => $this->encode(str_repeat('b', 16))]];
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public function test_guests_and_inactive_accounts_cannot_register_devices(): void
    {
        foreach (['status', 'subscribe', 'unsubscribe'] as $action) {
            $this->postJson('/notifications/push/'.$action, $this->payload())->assertUnauthorized();
        }
        $this->actingAs($this->user('suspended'))->postJson('/notifications/push/subscribe', $this->payload())
            ->assertRedirect('/login');
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_subscription_is_idempotent_and_owner_is_always_the_authenticated_user(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $payload = $this->payload() + ['user_id' => $other->id];
        $this->actingAs($owner)->postJson('/notifications/push/subscribe', $payload)
            ->assertOk()->assertJson(['enabled' => true])->assertCookie('push_subscription_id');
        $this->postJson('/notifications/push/subscribe', $payload)->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $owner->id]);
    }

    public function test_another_account_cannot_claim_inspect_or_delete_a_subscription(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->postJson('/notifications/push/subscribe', $this->payload())->assertOk();
        $this->actingAs($this->user())->postJson('/notifications/push/subscribe', $this->payload())->assertConflict();
        $this->postJson('/notifications/push/status', $this->payload())->assertExactJson(['enabled' => false]);
        $this->postJson('/notifications/push/unsubscribe', $this->payload())->assertOk();
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $owner->id]);
    }

    public function test_endpoints_cannot_point_to_arbitrary_hosts_or_local_services(): void
    {
        $this->actingAs($this->user());
        foreach (['http://fcm.googleapis.com/fcm/send/a', 'https://127.0.0.1/fcm/send/a',
            'https://evil.example/fcm/send/a', 'https://fcm.googleapis.com.evil.example/fcm/send/a',
            'https://fcm.googleapis.com@evil.example/fcm/send/a', 'https://fcm.googleapis.com:444/fcm/send/a',
            'https://fcm.googleapis.com/fcm/send/a?redirect=http://localhost',
            'https://fcm.googleapis.com/other/path'] as $endpoint) {
            $this->postJson('/notifications/push/subscribe', array_replace($this->payload(), ['endpoint' => $endpoint]))
                ->assertUnprocessable()->assertJsonValidationErrors('endpoint');
        }
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_bad_browser_keys_and_malformed_input_are_rejected(): void
    {
        $this->actingAs($this->user());
        foreach ([['keys' => ['p256dh' => 'bad', 'auth' => 'bad']], ['endpoint' => []],
            ['keys' => []], ['keys' => ['p256dh' => $this->encode(str_repeat('a', 65)),
                'auth' => $this->encode(str_repeat('b', 16))]]] as $changes) {
            $this->postJson('/notifications/push/subscribe', array_replace($this->payload(), $changes))
                ->assertUnprocessable();
        }
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    /** A student with a seller row, so the Profile page shows the push setting. */
    private function seller(): User
    {
        $user = $this->user();
        $user->student()->create(['matric_no' => '2021000099'])->seller()->create(['qr_code_path' => 'qr/test.png']);

        return $user->refresh();
    }

    public function test_missing_configuration_refuses_registration_and_private_key_never_reaches_the_page(): void
    {
        $this->actingAs($this->seller())->get('/profile')->assertOk()
            ->assertSee('test-public-key')->assertDontSee('never-show-this-private-key');
        config(['webpush.vapid.privateKey' => null]);
        $this->postJson('/notifications/push/subscribe', $this->payload())->assertStatus(503);
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_disabling_one_device_preserves_other_devices(): void
    {
        $this->actingAs($this->user());
        $this->postJson('/notifications/push/subscribe', $this->payload())->assertOk();
        $this->postJson('/notifications/push/subscribe', $this->payload('laptop'))->assertOk();
        $this->postJson('/notifications/push/unsubscribe', $this->payload())
            ->assertOk()->assertCookieExpired('push_subscription_id');
        $this->postJson('/notifications/push/status', $this->payload())->assertExactJson(['enabled' => false]);
        $this->postJson('/notifications/push/status', $this->payload('laptop'))->assertExactJson(['enabled' => true]);
        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_logout_detaches_only_this_browsers_subscription(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->postJson('/notifications/push/subscribe', $this->payload())->assertOk();
        $phone = $owner->pushSubscriptions()->firstOrFail();
        $this->postJson('/notifications/push/subscribe', $this->payload('laptop'))->assertOk();
        $this->withCookie('push_subscription_id', (string) $phone->id)->post('/logout')->assertRedirect('/');
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $phone->id]);
        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_logout_cannot_detach_a_different_users_subscription(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->postJson('/notifications/push/subscribe', $this->payload())->assertOk();
        $phone = $owner->pushSubscriptions()->firstOrFail();
        $this->actingAs($this->user())->withCookie('push_subscription_id', (string) $phone->id)
            ->post('/logout')->assertRedirect('/');
        $this->assertDatabaseHas('push_subscriptions', ['id' => $phone->id]);
    }

    public function test_suspension_detaches_the_browser_on_the_next_protected_request(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->postJson('/notifications/push/subscribe', $this->payload())->assertOk();
        $phone = $owner->pushSubscriptions()->firstOrFail();
        $owner->account_status = 'suspended';
        $owner->save();
        $this->withCookie('push_subscription_id', (string) $phone->id)->get('/browse')->assertRedirect('/login');
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $phone->id]);
    }
}
