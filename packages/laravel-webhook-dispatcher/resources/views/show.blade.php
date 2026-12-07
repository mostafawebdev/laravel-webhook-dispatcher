@extends('webhooks::layout')

@section('title', $endpoint->host())

@section('content')
    <p class="crumbs"><a href="{{ route('webhooks.index') }}">Deliveries</a> / {{ $endpoint->host() }}</p>

    <div class="page-head">
        <div>
            <p class="eyebrow">Endpoint</p>
            <h1>{{ $endpoint->host() }}</h1>
            <p class="lede mono">{{ $endpoint->url }}</p>
        </div>
        <div class="head-actions">
            <form method="post" action="{{ route('webhooks.test', $endpoint) }}">
                @csrf
                <button class="btn btn-dark" type="submit">Send test event</button>
            </form>
            <form method="post" action="{{ route('webhooks.toggle', $endpoint) }}">
                @csrf
                <button class="btn" type="submit">{{ $endpoint->active ? 'Pause' : 'Resume' }}</button>
            </form>
        </div>
    </div>

    <div class="split">
        <div class="card">
            <div class="section-title"><h2>Subscribed events</h2></div>
            <p class="row">
                @foreach ($endpoint->events as $event)
                    <span class="chip">{{ $event }}</span>
                @endforeach
            </p>
            <p class="subtle" style="margin-top:12px">{{ $endpoint->description }}</p>
        </div>
        <div class="card">
            <div class="section-title"><h2>Signing secret</h2></div>
            <p class="mono">{{ $endpoint->maskedSecret() }}</p>
            <p class="subtle" style="margin-top:10px">Every request carries <span class="mono">{{ config('webhooks.signature_header') }}</span>, an HMAC of the timestamp and the raw body. The receiver recomputes it with this secret.</p>
        </div>
    </div>

    <div class="card table-card">
        <table>
            <thead><tr><th>Sent</th><th>Event</th><th>Attempts</th><th>Response</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($deliveries as $delivery)
                <tr>
                    <td class="nowrap">{{ $delivery->created_at->format('d M H:i') }}</td>
                    <td class="mono">{{ $delivery->event }}</td>
                    <td class="num-cell">{{ $delivery->attempts }}</td>
                    <td class="subtle">{{ $delivery->response_status ?? '—' }}</td>
                    <td><span class="badge badge-{{ $delivery->status }}">{{ $delivery->statusLabel() }}</span></td>
                    <td class="actions"><a class="btn btn-small btn-quiet" href="{{ route('webhooks.delivery', $delivery) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Nothing sent to this endpoint yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
