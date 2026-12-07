<?php

namespace Mostafawebdev\WebhookDispatcher\Support;

use Mostafawebdev\WebhookDispatcher\Jobs\DeliverWebhook;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;

/**
 * Fan one event out to every endpoint that subscribes to it.
 *
 * One delivery row per endpoint per event, created before the job runs, so a
 * webhook that never gets delivered is still visible in the log as pending
 * rather than simply missing.
 */
class Dispatcher
{
    public function send(string $event, array $payload): array
    {
        $deliveries = [];

        $endpoints = Endpoint::query()->where('active', true)->get();

        foreach ($endpoints as $endpoint) {
            if (! $endpoint->listensTo($event)) {
                continue;
            }

            $delivery = Delivery::create([
                'endpoint_id' => $endpoint->id,
                'event' => $event,
                'payload' => $payload,
                'status' => 'pending',
                'attempts' => 0,
            ]);

            DeliverWebhook::dispatch($delivery->id);

            $deliveries[] = $delivery;
        }

        return $deliveries;
    }

    public function replay(Delivery $delivery): Delivery
    {
        $copy = Delivery::create([
            'endpoint_id' => $delivery->endpoint_id,
            'event' => $delivery->event,
            'payload' => $delivery->payload,
            'status' => 'pending',
            'attempts' => 0,
            'replay_of' => $delivery->id,
        ]);

        DeliverWebhook::dispatch($copy->id);

        return $copy;
    }
}
