<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Deliveries') · Relay</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="wrap">
        <a class="brand" href="{{ route('webhooks.index') }}">
            <strong>Relay</strong>
            <span>Outgoing webhooks</span>
        </a>
        <nav class="top">
            <a href="{{ route('webhooks.index') }}" class="{{ request()->routeIs('webhooks.*') ? 'on' : '' }}">Deliveries</a>
            <a href="{{ route('webhooks.index', ['status' => 'failed']) }}">Failed</a>
            <a href="{{ route('webhooks.index', ['status' => 'pending']) }}">Pending</a>
        </nav>
    </div>
</header>

<main class="wrap page">
    @if (session('status'))
        <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>

<footer class="wrap foot">
    <span>Relay · a demo of mostafawebdev/laravel-webhook-dispatcher</span>
    <span>Every endpoint, payload and response here is invented.</span>
</footer>
</body>
</html>
