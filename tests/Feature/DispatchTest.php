<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mostafawebdev\WebhookDispatcher\Jobs\DeliverWebhook;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;
use Mostafawebdev\WebhookDispatcher\Support\Dispatcher;
use Tests\TestCase;

class DispatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_one_delivery_per_subscribed_endpoint(): void
    {
        Queue::fake();

        $this->endpoint(['order.created']);
        $this->endpoint(['invoice.paid']);

        $deliveries = $this->app->make(Dispatcher::class)->send('order.created', ['order' => 'ORD-1']);

        $this->assertCount(1, $deliveries);
        $this->assertSame('pending', $deliveries[0]->status);
        $this->assertSame(0, $deliveries[0]->attempts);
        Queue::assertPushed(DeliverWebhook::class, 1);
    }

    public function test_a_wildcard_endpoint_gets_every_event(): void
    {
        Queue::fake();

        $this->endpoint(['*']);

        $this->app->make(Dispatcher::class)->send('anything.happened', []);

        $this->assertSame(1, Delivery::count());
    }

    public function test_a_paused_endpoint_is_skipped(): void
    {
        Queue::fake();

        $this->endpoint(['order.created'], active: false);

        $this->app->make(Dispatcher::class)->send('order.created', []);

        $this->assertSame(0, Delivery::count());
    }

    public function test_an_event_nobody_listens_to_creates_nothing(): void
    {
        Queue::fake();

        $this->endpoint(['invoice.paid']);

        $this->assertSame([], $this->app->make(Dispatcher::class)->send('order.created', []));
        $this->assertSame(0, Delivery::count());
    }

    public function test_each_delivery_gets_its_own_uuid(): void
    {
        Queue::fake();

        $this->endpoint(['*']);
        $this->endpoint(['*']);

        $this->app->make(Dispatcher::class)->send('order.created', []);

        $this->assertSame(2, Delivery::query()->distinct()->count('uuid'));
    }

    private function endpoint(array $events, bool $active = true): Endpoint
    {
        return Endpoint::create([
            'url' => 'https://hooks.example.com/'.uniqid(),
            'description' => 'test',
            'secret' => 'secret',
            'events' => $events,
            'active' => $active,
        ]);
    }
}
