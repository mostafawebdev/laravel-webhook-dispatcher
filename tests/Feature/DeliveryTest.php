<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mostafawebdev\WebhookDispatcher\Jobs\DeliverWebhook;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;
use Mostafawebdev\WebhookDispatcher\Support\Signature;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_2xx_response_marks_the_delivery_delivered(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response(['ok' => true], 200)]);

        $delivery = $this->delivery();

        (new DeliverWebhook($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('delivered', $delivery->status);
        $this->assertSame(200, $delivery->response_status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertNotNull($delivery->delivered_at);
        $this->assertNotNull($delivery->duration_ms);
    }

    public function test_the_request_is_signed_and_carries_the_delivery_id(): void
    {
        Http::fake(['hooks.example.com/*' => Http::response('ok', 200)]);

        $delivery = $this->delivery();

        (new DeliverWebhook($delivery->id))->handle();

        Http::assertSent(function ($request) use ($delivery) {
            $header = $request->header(config('webhooks.signature_header'))[0] ?? '';

            return $request->url() === 'https://hooks.example.com/orders'
                && $request->header('X-Relay-Delivery')[0] === $delivery->uuid
                && $request->header('X-Relay-Event')[0] === 'order.created'
                && Signature::verify($header, $request->body(), 'secret-123');
        });
    }

    public function test_a_500_schedules_a_retry_and_counts_the_attempt(): void
    {
        Queue::fake();
        Http::fake(['hooks.example.com/*' => Http::response('upstream down', 503)]);

        $delivery = $this->delivery();

        (new DeliverWebhook($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('pending', $delivery->status);
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(503, $delivery->response_status);
        $this->assertNotNull($delivery->next_attempt_at);
        $this->assertEqualsWithDelta(60, (int) now()->diffInSeconds($delivery->next_attempt_at, false), 2);
        Queue::assertPushed(DeliverWebhook::class, 1);
    }

    public function test_the_last_attempt_marks_the_delivery_failed(): void
    {
        Queue::fake();
        Http::fake(['hooks.example.com/*' => Http::response('nope', 500)]);

        $delivery = $this->delivery(['attempts' => count(config('webhooks.backoff'))]);

        (new DeliverWebhook($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('failed', $delivery->status);
        $this->assertNull($delivery->next_attempt_at);
        Queue::assertNothingPushed();
    }

    public function test_a_connection_error_is_recorded_as_the_reason(): void
    {
        Queue::fake();
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $delivery = $this->delivery();

        (new DeliverWebhook($delivery->id))->handle();

        $delivery->refresh();

        $this->assertSame('pending', $delivery->status);
        $this->assertStringContainsString('Connection timed out', $delivery->error);
        $this->assertNull($delivery->response_status);
    }

    public function test_a_delivered_delivery_is_not_sent_twice(): void
    {
        Http::fake();
        $delivery = $this->delivery(['status' => 'delivered', 'attempts' => 1]);

        (new DeliverWebhook($delivery->id))->handle();

        Http::assertNothingSent();
    }

    private function delivery(array $overrides = []): Delivery
    {
        $endpoint = Endpoint::create([
            'url' => 'https://hooks.example.com/orders',
            'description' => 'test',
            'secret' => 'secret-123',
            'events' => ['order.created'],
            'active' => true,
        ]);

        return Delivery::create(array_merge([
            'endpoint_id' => $endpoint->id,
            'event' => 'order.created',
            'payload' => ['order' => 'ORD-1'],
            'status' => 'pending',
            'attempts' => 0,
        ], $overrides));
    }
}
