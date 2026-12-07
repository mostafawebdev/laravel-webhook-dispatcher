<?php

namespace Mostafawebdev\WebhookDispatcher\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Support\Signature;
use Throwable;

/**
 * One attempt at one delivery.
 *
 * Retries are scheduled by this job rather than by the queue's $tries, because
 * the waiting list lives in config and the next attempt time has to be visible
 * in the delivery log. A job that re-dispatches itself with a delay keeps both
 * in one place.
 */
class DeliverWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(): void
    {
        $delivery = Delivery::query()->with('endpoint')->find($this->deliveryId);

        if (! $delivery || $delivery->isDelivered() || ! $delivery->endpoint) {
            return;
        }

        $endpoint = $delivery->endpoint;
        $body = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES);
        $signature = Signature::sign($body, $endpoint->secret);
        $started = microtime(true);

        try {
            $response = Http::withHeaders([
                config('webhooks.signature_header', 'X-Relay-Signature') => $signature,
                'Content-Type' => 'application/json',
                'User-Agent' => 'Relay/1.0',
                'X-Relay-Delivery' => $delivery->uuid,
                'X-Relay-Event' => $delivery->event,
            ])->timeout((int) config('webhooks.timeout', 10))
                ->withBody($body, 'application/json')
                ->post($endpoint->url);
        } catch (Throwable $e) {
            $this->failed($delivery, null, null, $this->elapsed($started), $e->getMessage());

            return;
        }

        $duration = $this->elapsed($started);

        if ($response->successful()) {
            $delivery->forceFill([
                'status' => 'delivered',
                'attempts' => $delivery->attempts + 1,
                'response_status' => $response->status(),
                'response_body' => substr($response->body(), 0, 2000),
                'duration_ms' => $duration,
                'delivered_at' => now(),
                'next_attempt_at' => null,
                'error' => null,
            ])->save();

            return;
        }

        $this->failed($delivery, $response->status(), substr($response->body(), 0, 2000), $duration, null);
    }

    protected function failed(Delivery $delivery, ?int $status, ?string $body, int $duration, ?string $error): void
    {
        $attempts = $delivery->attempts + 1;
        $backoff = config('webhooks.backoff', []);
        $wait = $backoff[$attempts - 1] ?? null;

        $delivery->forceFill([
            'attempts' => $attempts,
            'response_status' => $status,
            'response_body' => $body,
            'duration_ms' => $duration,
            'error' => $error,
            'status' => $wait === null ? 'failed' : 'pending',
            'next_attempt_at' => $wait === null ? null : now()->addSeconds($wait),
        ])->save();

        if ($wait !== null) {
            static::dispatch($delivery->id)->delay(now()->addSeconds($wait));

            return;
        }

        Log::warning('[relay] webhook gave up', [
            'delivery' => $delivery->uuid,
            'event' => $delivery->event,
            'url' => $delivery->endpoint?->url,
            'attempts' => $attempts,
            'status' => $status,
        ]);
    }

    protected function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
