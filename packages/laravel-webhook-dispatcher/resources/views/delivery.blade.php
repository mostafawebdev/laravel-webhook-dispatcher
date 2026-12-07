@extends('webhooks::layout')

@section('title', 'Delivery #'.$delivery->id)

@section('content')
    <p class="crumbs"><a href="{{ route('webhooks.index') }}">Deliveries</a> / #{{ $delivery->id }}</p>

    <div class="page-head">
        <div>
            <p class="eyebrow">{{ $delivery->event }} · {{ $delivery->created_at->format('D d M Y, H:i:s') }}</p>
            <h1>Delivery #{{ $delivery->id }}</h1>
            <p class="lede">{{ $delivery->endpoint?->url }}</p>
        </div>
        <div class="head-actions">
            <span class="badge badge-{{ $delivery->status }}" style="padding:8px 14px">{{ $delivery->statusLabel() }}</span>
            <form method="post" action="{{ route('webhooks.replay', $delivery) }}">
                @csrf
                <button class="btn" type="submit">Replay</button>
            </form>
        </div>
    </div>

    @if ($delivery->replay_of)
        <p class="subtle" style="margin:-8px 0 18px">A replay of delivery #{{ $delivery->replay_of }}.</p>
    @endif

    <div class="split">
        <div class="card">
            <div class="section-title"><h2>What was sent</h2></div>
            <p class="subtle" style="margin:0 0 8px">Headers</p>
            <pre class="code small">{{ config('webhooks.signature_header') }}: {{ $signature }}
Content-Type: application/json
X-Relay-Delivery: {{ $delivery->uuid }}
X-Relay-Event: {{ $delivery->event }}</pre>
            <p class="subtle" style="margin:14px 0 8px">Body</p>
            <pre class="code small">{{ json_encode($delivery->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </div>

        <div class="card">
            <div class="section-title"><h2>Attempts</h2><span class="subtle">{{ $delivery->attempts }} of {{ count(config('webhooks.backoff')) + 1 }}</span></div>
            <dl class="kv">
                <dt>Status</dt><dd>{{ $delivery->statusLabel() }}</dd>
                <dt>Attempts</dt><dd>{{ $delivery->attempts }}</dd>
                <dt>Response</dt><dd>{{ $delivery->response_status ?? '—' }}</dd>
                <dt>Duration</dt><dd>{{ $delivery->duration_ms !== null ? $delivery->duration_ms.' ms' : '—' }}</dd>
                <dt>Next try</dt><dd>{{ $delivery->next_attempt_at?->diffForHumans() ?? '—' }}</dd>
                <dt>Delivered</dt><dd>{{ $delivery->delivered_at?->format('d M H:i:s') ?? '—' }}</dd>
                @if ($delivery->error)
                    <dt>Error</dt><dd class="mono">{{ $delivery->error }}</dd>
                @endif
            </dl>

            @if ($delivery->response_body)
                <p class="subtle" style="margin:14px 0 8px">Receiver said</p>
                <pre class="code small">{{ $delivery->bodyPreview() }}</pre>
            @endif
        </div>
    </div>
@endsection
