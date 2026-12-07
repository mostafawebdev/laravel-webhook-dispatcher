<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mostafawebdev\WebhookDispatcher\Jobs\DeliverWebhook;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_log_lists_endpoints_and_deliveries(): void
    {
        $delivery = $this->delivery();

        $this->get(route('webhooks.index'))
            ->assertOk()
            ->assertSee('hooks.example.com')
            ->assertSee('order.created')
            ->assertSee('#'.$delivery->id);
    }

    public function test_the_log_filters_by_status(): void
    {
        $failed = $this->delivery(['status' => 'failed', 'event' => 'order.cancelled']);
        $delivered = $this->delivery(['status' => 'delivered', 'event' => 'order.paid']);

        $this->get(route('webhooks.index', ['status' => 'failed']))
            ->assertSee('#'.$failed->id)
            ->assertDontSee('#'.$delivered->id);
    }

    public function test_a_delivery_page_shows_the_signature_and_the_body(): void
    {
        $delivery = $this->delivery();

        $this->get(route('webhooks.delivery', $delivery))
            ->assertOk()
            ->assertSee('X-Relay-Signature')
            ->assertSee($delivery->uuid);
    }

    public function test_replay_creates_a_new_delivery_pointing_at_the_old_one(): void
    {
        Queue::fake();
        $delivery = $this->delivery(['status' => 'failed', 'attempts' => 6]);

        $this->post(route('webhooks.replay', $delivery))->assertRedirect();

        $copy = Delivery::query()->where('replay_of', $delivery->id)->sole();

        $this->assertSame('pending', $copy->status);
        $this->assertSame('order.created', $copy->event);
        Queue::assertPushed(DeliverWebhook::class, 1);
    }

    public function test_an_endpoint_can_be_paused(): void
    {
        $endpoint = $this->delivery()->endpoint;

        $this->post(route('webhooks.toggle', $endpoint))->assertRedirect();

        $this->assertFalse($endpoint->refresh()->active);
    }

    private function delivery(array $overrides = []): Delivery
    {
        $endpoint = Endpoint::create([
            'url' => 'https://hooks.example.com/orders',
            'description' => 'Order events',
            'secret' => 'secret-123',
            'events' => ['order.created', 'order.paid', 'order.cancelled'],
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
