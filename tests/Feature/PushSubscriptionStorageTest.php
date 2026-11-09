<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PushSubscriptionStorageTest extends TestCase
{
    use RefreshDatabase;

    private function subscription(string $device): array
    {
        return [
            'endpoint' => 'https://push.example.test/'.$device,
            'public_key' => 'browser-public-key',
            'auth_token' => 'browser-auth-secret',
        ];
    }

    public function test_one_user_can_have_multiple_devices_without_exposing_subscription_secrets(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $phone = $user->pushSubscriptions()->create($this->subscription('phone'));
        $user->pushSubscriptions()->create($this->subscription('laptop'));

        $this->assertSame(2, $user->pushSubscriptions()->count());
        $this->assertSame(0, $other->pushSubscriptions()->count());
        $this->assertTrue($phone->user->is($user));
        $this->assertNotNull($phone->fresh()->subscribed_at);
        foreach (['endpoint', 'endpoint_hash', 'public_key', 'auth_token'] as $field) {
            $this->assertArrayNotHasKey($field, $phone->toArray());
        }
    }

    public function test_a_browser_endpoint_cannot_be_assigned_to_two_users(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $first->pushSubscriptions()->create($this->subscription('phone'));

        $this->expectException(QueryException::class);
        $second->pushSubscriptions()->create($this->subscription('phone'));
    }

    public function test_deleting_a_user_removes_only_their_subscriptions(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $first->pushSubscriptions()->create($this->subscription('phone'));
        $retained = $second->pushSubscriptions()->create($this->subscription('laptop'));

        $first->delete();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $retained->id, 'user_id' => $second->id]);
    }
}
