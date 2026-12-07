# Relay

Outgoing webhooks for Laravel: one call fans an event out to every endpoint that subscribes to it, each
attempt is signed so the receiver can prove it came from you, and every attempt is logged with the
payload, the response and the time it took. When something breaks at 2am you can see which endpoint
said what, and send it again.

![The delivery log: endpoints, their secrets, and every attempt with its response](docs/screenshots/01-deliveries.png)

## What it does

- **Fans out by event.** `Webhook::send('order.created', $payload)` writes one delivery row per active
  endpoint subscribed to that event, then queues the first attempt. Endpoints subscribe to named
  events or to `*`.
- **Signs every request.** `X-Relay-Signature: t=1769662153,v1=<hmac>` — an HMAC-SHA256 of
  `timestamp.body` keyed with the endpoint's own secret. The receiver recomputes it, compares in
  constant time, and rejects anything older than the tolerance window so a captured request cannot be
  replayed forever.
- **Retries on a schedule you can read.** Five retries at 60s, 5m, 15m, 1h and 6h by default, then the
  delivery is marked failed. The next attempt time is stored on the row, so the log tells you when the
  next try is, not just that one is coming.
- **Keeps the evidence.** Request headers and body, response status and the first 2KB of the response
  body, duration in milliseconds, and the error text when the connection itself failed.
- **Replays.** A failed delivery can be re-sent as a new delivery pointing at the old one
  (`replay_of`), so the history of the original attempt stays intact.
- **Pauses endpoints.** A receiver that is down for maintenance can be switched off without deleting
  its secret and its history.

![One delivery: the signature that was sent, the body, and what the receiver answered](docs/screenshots/03-delivery.png)

## Stack

| Layer | Choice |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Package | `packages/laravel-webhook-dispatcher`, installed into the demo app through a Composer path repository |
| Views | Blade, one hand-written stylesheet in `public/css/app.css` |
| Database | SQLite by default, MySQL/Postgres by changing `.env` |
| Tests | PHPUnit 12, 22 tests, 51 assertions |

## Requirements

- PHP 8.3 or newer with `pdo_sqlite`, `mbstring`, `dom`, `fileinfo`
- Composer 2

## Run it locally

```bash
git clone <this-repo> relay && cd relay
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Open http://127.0.0.1:8000. The seeder builds three endpoints and six deliveries — two delivered, one
still retrying, one given up after six attempts, one replayed — so the log has something to show on
first load. Every host, payload and response in it is invented, on `.example` domains.

Deliveries are queued. To watch a real attempt happen, set `QUEUE_CONNECTION=sync` in `.env` and press
"Send test event" on an endpoint page, or run `php artisan queue:work` in a second terminal.

## Using it in an app

```php
use Mostafawebdev\WebhookDispatcher\Facades\Webhook;

Webhook::send('order.created', [
    'order' => 'ORD-2288',
    'total' => 149.00,
]);
```

That is the whole integration: one facade call. Endpoints live in `webhook_endpoints` (url, secret,
events, active) and can be created from code, a seeder or a small admin screen of your own. The
dashboard this repo ships with is a demo of one.

## Verifying a signature on the receiving end

```php
use Mostafawebdev\WebhookDispatcher\Support\Signature;

$header = $request->header('X-Relay-Signature');

if (! Signature::verify($header, $request->getContent(), $endpointSecret)) {
    abort(401);
}
```

`verify()` parses `t=` and `v1=`, rejects a timestamp more than `webhooks.tolerance` seconds away from
now (300 by default), rebuilds the HMAC over `timestamp.body` and compares with `hash_equals`. It
returns false rather than throwing, so a malformed header is a 401 and not a 500.

## How an attempt works

`Dispatcher::send()` creates the delivery rows first, then dispatches `DeliverWebhook` for each one.
The job makes exactly one HTTP attempt (`$tries = 1`) and decides what happens next itself: on 2xx it
marks the delivery delivered; on anything else it counts the attempt, looks up the wait for that
attempt number in `config('webhooks.backoff')` and re-dispatches itself with a delay. When the backoff
list runs out the delivery is marked failed and a warning is logged.

Two consequences worth knowing:

- **The queue retry is not the webhook retry.** Leaving the queue to retry a job would put the wait in
  the queue's config and hide the next attempt time from the log. Doing it here keeps the schedule in
  one file that a receiver's support team can be shown.
- **A pending delivery is not a lost one.** The row exists before the first attempt, so a worker that
  never runs shows up as pending rather than as nothing at all.

## Tests

```bash
php artisan test
```

22 tests, 51 assertions, in-memory SQLite, with `Http::fake()` standing in for the receiver.

| File | Covers |
| --- | --- |
| `SignatureTest` | Signing, verifying, a changed body, the wrong secret, an old timestamp, a malformed header |
| `DispatchTest` | Fan-out to subscribed endpoints, `*` subscribers, paused endpoints skipped, one row per endpoint, the job queued |
| `DeliveryTest` | 2xx marks delivered, headers and signature on the wire, 5xx schedules the next attempt, the last attempt gives up, connection errors recorded, a delivered delivery is not sent twice |
| `DashboardTest` | The log, the status filter, the delivery page with signature and body, replay, pausing an endpoint |

## Decisions worth arguing about

- **A per-endpoint secret, not one global key.** A leaked secret then costs you one endpoint, and
  rotating it is a column update rather than a deploy that invalidates every receiver at once.
- **The timestamp is inside the signed string.** Signing the body alone lets an attacker replay a
  valid request forever. Signing `timestamp.body` and rejecting old timestamps bounds that window to
  five minutes, at the cost of receivers needing a clock that is roughly right.
- **`replay_of` instead of reusing the row.** Replaying into the original row would overwrite the
  evidence of what the receiver actually answered the first time, which is the thing you opened the
  log to see.
- **Delivery rows are written before the attempt.** It costs one insert per endpoint per event and
  buys a log that shows work that was scheduled but never ran.
- **No exponential backoff formula.** A hand-written list is easy to read, easy to change, and ends
  on a known attempt count. A formula is more elegant and tells nobody when the last try is.

## If this went to production

Put deliveries on their own queue so a slow receiver cannot starve the rest of the app, cap concurrent
attempts per endpoint so one bad host does not take the worker pool, move the payload and response
bodies to a table with retention (they grow faster than anything else here), add a circuit breaker that
pauses an endpoint after N consecutive failures, and alert on the failed count rather than reading the
log. The package leaves all of that to the application on purpose.

## License

MIT. See [LICENSE](LICENSE).
