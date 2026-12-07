<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;

/**
 * Three invented receivers and the deliveries that came out of them.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Delivery::query()->delete();
        Endpoint::query()->delete();

        $orders = Endpoint::create([
            'url' => 'https://hooks.example.com/orders',
            'description' => 'Order events for the warehouse app',
            'secret' => str_repeat('a1b2c3d4', 6),
            'events' => ['order.created', 'order.paid', 'order.cancelled'],
            'active' => true,
        ]);

        $billing = Endpoint::create([
            'url' => 'https://billing.example.net/webhooks/relay',
            'description' => 'Invoice and payment events for the accounting sync',
            'secret' => str_repeat('9f8e7d6c', 6),
            'events' => ['invoice.paid', 'invoice.overdue'],
            'active' => true,
        ]);

        Endpoint::create([
            'url' => 'https://partner.example.org/hooks/everything',
            'description' => 'Partner sandbox, paused until they finish their receiver',
            'secret' => str_repeat('5c4b3a29', 6),
            'events' => ['*'],
            'active' => false,
        ]);

        $rows = [
            [$orders, 'order.created', ['order' => 'ORD-2291', 'total' => 189.00], 'delivered', 1, 200, '{"ok":true}', 118, 6],
            [$orders, 'order.paid', ['order' => 'ORD-2291', 'paid_at' => '2026-12-07T04:12:00Z'], 'delivered', 1, 200, '{"ok":true}', 96, 41],
            [$billing, 'invoice.paid', ['invoice' => 'INV-1041', 'amount' => 4200.00], 'delivered', 2, 200, '{"received":true}', 240, 62],
            [$billing, 'invoice.overdue', ['invoice' => 'INV-1043', 'days_late' => 4], 'pending', 2, 503, 'upstream unavailable', 51, 12],
            [$orders, 'order.cancelled', ['order' => 'ORD-2288', 'reason' => 'customer'], 'failed', 6, 500, 'internal error', 74, 300],
            [$billing, 'invoice.paid', ['invoice' => 'INV-1042', 'amount' => 1990.00], 'delivered', 1, 200, '{"received":true}', 132, 420],
        ];

        foreach ($rows as [$endpoint, $event, $payload, $status, $attempts, $code, $body, $ms, $minutesAgo]) {
            Delivery::create([
                'endpoint_id' => $endpoint->id,
                'event' => $event,
                'payload' => $payload,
                'status' => $status,
                'attempts' => $attempts,
                'response_status' => $code,
                'response_body' => $body,
                'duration_ms' => $ms,
                'delivered_at' => $status === 'delivered' ? now()->subMinutes($minutesAgo) : null,
                'next_attempt_at' => $status === 'pending' ? now()->addMinutes(5) : null,
                'created_at' => now()->subMinutes($minutesAgo),
                'updated_at' => now()->subMinutes($minutesAgo),
            ]);
        }
    }
}
