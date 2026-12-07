@extends('webhooks::layout')

@section('title', 'Deliveries')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Outgoing webhooks</p>
            <h1>Deliveries</h1>
            <p class="lede">Every attempt is signed, logged and retried on a fixed schedule until the receiver answers 2xx.</p>
        </div>
    </div>

    <section class="stats">
        <div class="stat"><span class="num">{{ $stats['delivered'] }}</span><span class="label">Delivered</span></div>
        <div class="stat"><span class="num">{{ $stats['pending'] }}</span><span class="label">Pending</span></div>
        <div class="stat"><span class="num">{{ $stats['failed'] }}</span><span class="label">Given up</span></div>
        <div class="stat"><span class="num">{{ $stats['endpoints'] }}</span><span class="label">Live endpoints</span></div>
    </section>

    <div class="card">
        <div class="section-title"><h2>Endpoints</h2><span class="subtle">{{ $endpoints->count() }} registered</span></div>
        <table>
            <thead><tr><th>Endpoint</th><th>Events</th><th>Secret</th><th>Deliveries</th><th>State</th><th></th></tr></thead>
            <tbody>
            @foreach ($endpoints as $endpoint)
                <tr>
                    <td>
                        <a class="strong" href="{{ route('webhooks.show', $endpoint) }}">{{ $endpoint->host() }}</a>
                        <span class="dim mono">{{ \Illuminate\Support\Str::limit($endpoint->url, 52) }}</span>
                    </td>
                    <td>
                        @foreach ($endpoint->events as $event)
                            <span class="chip">{{ $event }}</span>
                        @endforeach
                    </td>
                    <td class="mono subtle">{{ $endpoint->maskedSecret() }}</td>
                    <td class="subtle">{{ $endpoint->deliveries_count }}</td>
                    <td><span class="badge {{ $endpoint->active ? 'badge-on' : 'badge-off' }}">{{ $endpoint->active ? 'Live' : 'Paused' }}</span></td>
                    <td class="actions">
                        <form method="post" action="{{ route('webhooks.toggle', $endpoint) }}">
                            @csrf
                            <button class="btn btn-small" type="submit">{{ $endpoint->active ? 'Pause' : 'Resume' }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <form class="filters" method="get" action="{{ route('webhooks.index') }}">
        <label>
            <span>Endpoint</span>
            <select name="endpoint">
                <option value="">All endpoints</option>
                @foreach ($endpoints as $endpoint)
                    <option value="{{ $endpoint->id }}" @selected($filters['endpoint'] === (string) $endpoint->id)>{{ $endpoint->host() }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Status</span>
            <select name="status">
                <option value="">Any status</option>
                @foreach (['delivered', 'pending', 'failed'] as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn-dark" type="submit">Filter</button>
    </form>

    <div class="card table-card">
        <table>
            <thead><tr><th>Sent</th><th>Event</th><th>Endpoint</th><th>Attempts</th><th>Response</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($deliveries as $delivery)
                <tr>
                    <td class="nowrap">
                        <span class="strong">{{ $delivery->created_at->format('d M') }}</span>
                        <span class="dim">{{ $delivery->created_at->format('H:i:s') }}</span>
                    </td>
                    <td>
                        <span class="mono">{{ $delivery->event }}</span>
                        <span class="dim mono">#{{ $delivery->id }}</span>
                    </td>
                    <td class="subtle">{{ $delivery->endpoint?->host() }}</td>
                    <td class="num-cell">{{ $delivery->attempts }}</td>
                    <td class="subtle">
                        @if ($delivery->response_status)
                            <span class="mono">{{ $delivery->response_status }}</span> · {{ $delivery->duration_ms }}ms
                        @elseif ($delivery->error)
                            {{ \Illuminate\Support\Str::limit($delivery->error, 40) }}
                        @else
                            —
                        @endif
                    </td>
                    <td><span class="badge badge-{{ $delivery->status }}">{{ $delivery->statusLabel() }}</span></td>
                    <td class="actions"><a class="btn btn-small btn-quiet" href="{{ route('webhooks.delivery', $delivery) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No deliveries with these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="pager">{{ $deliveries->links() }}</div>
@endsection
