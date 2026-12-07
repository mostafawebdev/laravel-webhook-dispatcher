<?php

namespace Mostafawebdev\WebhookDispatcher\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Mostafawebdev\WebhookDispatcher\Models\Delivery;
use Mostafawebdev\WebhookDispatcher\Models\Endpoint;
use Mostafawebdev\WebhookDispatcher\Support\Dispatcher;
use Mostafawebdev\WebhookDispatcher\Support\Signature;

class WebhookController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'endpoint' => $request->string('endpoint')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        $deliveries = Delivery::query()
            ->with('endpoint')
            ->when($filters['endpoint'] !== '', fn ($q) => $q->where('endpoint_id', $filters['endpoint']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('webhooks::index', [
            'endpoints' => Endpoint::query()->withCount('deliveries')->orderBy('id')->get(),
            'deliveries' => $deliveries,
            'filters' => $filters,
            'stats' => [
                'delivered' => Delivery::query()->where('status', 'delivered')->count(),
                'failed' => Delivery::query()->where('status', 'failed')->count(),
                'pending' => Delivery::query()->where('status', 'pending')->count(),
                'endpoints' => Endpoint::query()->where('active', true)->count(),
            ],
        ]);
    }

    public function show(Endpoint $endpoint)
    {
        return view('webhooks::show', [
            'endpoint' => $endpoint,
            'deliveries' => $endpoint->deliveries()->orderByDesc('created_at')->limit(12)->get(),
        ]);
    }

    public function delivery(Delivery $delivery)
    {
        $delivery->load('endpoint');

        $body = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES);

        return view('webhooks::delivery', [
            'delivery' => $delivery,
            'signature' => Signature::sign($body, $delivery->endpoint->secret),
            'body' => $body,
        ]);
    }

    public function replay(Delivery $delivery, Dispatcher $dispatcher): RedirectResponse
    {
        $copy = $dispatcher->replay($delivery);

        return redirect()->route('webhooks.delivery', $copy)->with('status', 'Replay queued as delivery #'.$copy->id.'.');
    }

    public function toggle(Endpoint $endpoint): RedirectResponse
    {
        $endpoint->update(['active' => ! $endpoint->active]);

        return back()->with('status', $endpoint->active ? 'Endpoint switched on.' : 'Endpoint switched off.');
    }

    public function test(Endpoint $endpoint, Dispatcher $dispatcher): RedirectResponse
    {
        $dispatcher->send('webhook.test', [
            'message' => 'Test event from Relay',
            'endpoint' => $endpoint->id,
            'sent_at' => now()->toIso8601String(),
        ]);

        return back()->with('status', 'Test event queued. Run the worker to see it go out.');
    }
}
