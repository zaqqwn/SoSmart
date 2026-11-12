<?php

namespace Tests\Feature;

use App\Jobs\SendUrgentRequestPush;
use App\Models\UrgentRequest;
use App\Models\Category;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class UrgentRequestPushTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $seller;
    private Category $category;
    private PushSubscription $device;

    protected function setUp(): void
    {
        parent::setUp();
        Bus::fake();
        config(['webpush.vapid' => ['publicKey' => 'public', 'privateKey' => 'private', 'subject' => 'mailto:test@example.com']]);
        $this->buyer = $this->student('2021000001');
        $this->seller = $this->student('2021000002');
        $this->category = Category::create(['name' => 'Printing', 'slug' => 'printing']);
        $this->seller->student->seller()->create(['is_available' => true])->listings()->create([
            'category_id' => $this->category->id, 'title' => 'Printing', 'description' => 'Print', 'price' => '1.00',
        ]);
        $this->device = $this->device($this->seller, 'phone');
    }

    private function student(string $matric): User
    {
        $user = User::factory()->create(['account_status' => 'verified']);
        $user->student()->create(['matric_no' => $matric])->buyer()->create([]);
        return $user;
    }

    private function device(User $user, string $name): PushSubscription
    {
        return $user->pushSubscriptions()->create(['endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$name,
            'public_key' => 'fixture', 'auth_token' => 'fixture']);
    }

    private function urgentRequest(): UrgentRequest
    {
        return UrgentRequest::raise($this->buyer->student->buyer, $this->category->id, '5.00');
    }

    private function job(UrgentRequest $urgentRequest): SendUrgentRequestPush
    {
        return new SendUrgentRequestPush($urgentRequest->id, $this->device->id, $this->seller->id);
    }

    public function test_posting_queues_each_matching_device_but_not_the_buyer_or_unmatched_users(): void
    {
        $this->device($this->seller, 'laptop');
        $this->device($this->buyer, 'buyer');
        $this->device($this->student('2021000003'), 'unmatched');
        $this->actingAs($this->buyer)->post('/urgent-requests', ['category_id' => $this->category->id, 'compensation' => '5.00'])->assertRedirect();
        Bus::assertDispatchedTimes(SendUrgentRequestPush::class, 2);
        Bus::assertDispatched(SendUrgentRequestPush::class, fn ($job) => $job->recipientId === $this->seller->id
            && $job->afterCommit === true && $job->queue === 'webpush' && $job->connection === 'database');
        $this->assertDatabaseCount('urgent_requests', 1);
    }

    public function test_queue_failure_does_not_undo_the_urgent_request(): void
    {
        Bus::shouldReceive('dispatch')->andThrow(new RuntimeException('queue unavailable'));
        $this->actingAs($this->buyer)->post('/urgent-requests', ['category_id' => $this->category->id, 'compensation' => '5.00'])->assertRedirect();
        $this->assertDatabaseCount('urgent_requests', 1);
    }

    /** Without push configured, the request is still listed for matching sellers. */
    public function test_unconfigured_push_still_lists_the_request_in_available_work(): void
    {
        config(['webpush.vapid.privateKey' => null]);
        $this->actingAs($this->buyer)->post('/urgent-requests', ['category_id' => $this->category->id, 'compensation' => '5.00'])->assertRedirect();
        Bus::assertNothingDispatched();
        $this->actingAs($this->seller)->get('/urgent-requests/available')
            ->assertOk()
            ->assertSee(route('urgent-requests.accept', \App\Models\UrgentRequest::firstOrFail()), false);
    }

    public function test_live_job_sends_with_ttl_bounded_by_remaining_response_window(): void
    {
        $urgentRequest = $this->urgentRequest();
        $urgentRequest->forceFill(['expires_at' => now()->addSeconds(60)])->save();
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldReceive('send')->once()->withArgs(fn ($device, $ttl) => $device->id === $this->device->id
            && $ttl > 0 && $ttl <= 60)->andReturn('sent');
        $this->job($urgentRequest)->handle($sender);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $this->device->id]);
    }

    public function test_expired_or_closed_requests_are_not_sent(): void
    {
        Log::spy();
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldNotReceive('send');
        $expired = $this->urgentRequest();
        $expired->forceFill(['expires_at' => now()->subSecond()])->save();
        $this->job($expired)->handle($sender);
        $closed = $this->urgentRequest();
        $closed->close();
        $this->job($closed)->handle($sender);
        Log::shouldHaveReceived('info')->with('UrgentRequest push skipped.', [
            'urgent_request_id' => $expired->id, 'subscription_id' => $this->device->id,
            'reason' => 'request_not_live',
        ])->once();
    }

    public function test_seller_suspension_opt_out_or_removed_listing_blocks_delayed_delivery(): void
    {
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldNotReceive('send');
        $job = $this->job($this->urgentRequest());
        $this->seller->forceFill(['account_status' => 'suspended'])->save();
        $job->handle($sender);
        $this->seller->forceFill(['account_status' => 'verified'])->save();
        $this->seller->student->seller->update(['is_available' => false]);
        $job->handle($sender);
        $this->seller->student->seller->update(['is_available' => true]);
        $this->seller->student->seller->listings()->update(['moderation_status' => 'removed']);
        $job->handle($sender);
    }

    public function test_deleted_or_reassigned_subscription_cannot_receive_a_stale_job(): void
    {
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldNotReceive('send');
        $job = $this->job($this->urgentRequest());
        $this->device->forceFill(['user_id' => $this->buyer->id])->save();
        $job->handle($sender);
        $this->device->delete();
        $job->handle($sender);
    }

    public function test_expired_endpoint_is_removed_but_other_devices_remain(): void
    {
        $this->device($this->seller, 'laptop');
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldReceive('send')->once()->andReturn('expired');
        $this->job($this->urgentRequest())->handle($sender);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $this->device->id]);
        $this->assertDatabaseCount('push_subscriptions', 1);
    }

    public function test_temporary_failure_can_be_retried_without_deleting_the_subscription(): void
    {
        $sender = $this->mock(WebPushSender::class);
        $sender->shouldReceive('send')->once()->andThrow(new RuntimeException('Temporary failure'));
        try {
            $this->job($this->urgentRequest())->handle($sender);
            $this->fail('A temporary failure must reach the queue retry mechanism.');
        } catch (RuntimeException $error) {
            $this->assertSame('Temporary failure', $error->getMessage());
        }
        $this->assertDatabaseHas('push_subscriptions', ['id' => $this->device->id]);
    }
}
