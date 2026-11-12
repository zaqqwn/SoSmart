<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Services\WebPushSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Minishlink\WebPush\VAPID;
use Minishlink\WebPush\WebPush;
use RuntimeException;
use Tests\TestCase;
use Illuminate\Support\Facades\Log;

class WebPushSenderTest extends TestCase
{
    public function test_real_encryption_and_transport_status_handling_without_network_delivery(): void
    {
        Log::spy();
        $serverKeys = VAPID::createVapidKeys();
        $browserKeys = VAPID::createVapidKeys();
        $subscription = new PushSubscription([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/test-device',
            'public_key' => $browserKeys['publicKey'],
            'auth_token' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
        ]);
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response(201), new Response(404), new Response(410), new Response(403),
            new Response(429), new Response(503),
        ]));
        $stack->push(Middleware::history($history));
        $transport = new WebPush(auth: ['VAPID' => $serverKeys + ['subject' => 'mailto:test@example.com']],
            client: new Client(['handler' => $stack]));
        $sender = new class($transport) extends WebPushSender {
            public function __construct(private WebPush $webPush) {}
            protected function transport(): WebPush { return $this->webPush; }
        };

        foreach (['sent', 'expired', 'expired', 'rejected'] as $result) {
            $this->assertSame($result, $sender->send($subscription, 45));
        }
        foreach ([429, 503] as $status) {
            try {
                $sender->send($subscription, 45);
                $this->fail('Status '.$status.' must be retried.');
            } catch (RuntimeException $error) {
                $this->assertStringNotContainsString('test-device', $error->getMessage());
                $this->assertNull($error->getPrevious());
            }
        }
        $this->assertCount(6, $history);
        Log::shouldHaveReceived('info')->with('Web Push service response.', [
            'subscription_id' => null, 'http_status' => 201, 'accepted' => true, 'expired' => false,
        ])->once();
        $request = $history[0]['request'];
        $this->assertSame('45', $request->getHeaderLine('TTL'));
        $this->assertSame('high', $request->getHeaderLine('Urgency'));
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertNotEmpty($request->getHeaderLine('Authorization'));
        $this->assertNotEmpty((string) $request->getBody());
        $this->assertStringNotContainsString('{"type":"urgent-request"}', (string) $request->getBody());

        $subscription->endpoint = 'https://127.0.0.1/private';
        $this->assertSame('rejected', $sender->send($subscription, 45));
        $this->assertCount(6, $history);
    }
}
