<?php

namespace Mostafawebdev\WebhookDispatcher\Support;

/**
 * The signing scheme, and the only place that knows how it is built.
 *
 *   X-Relay-Signature: t=1765000000,v1=5f2c...
 *
 * v1 is HMAC-SHA256 over "<timestamp>.<raw body>". The timestamp is inside
 * the signed string so a captured request cannot be replayed later, and it is
 * sent separately so the receiver can compare it without parsing the body.
 */
final class Signature
{
    public static function sign(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return sprintf('t=%d,v1=%s', $timestamp, self::hash($payload, $secret, $timestamp));
    }

    public static function hash(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    public static function verify(
        string $header,
        string $payload,
        string $secret,
        int $tolerance = 300,
        ?int $now = null,
    ): bool {
        $parts = [];

        foreach (explode(',', $header) as $piece) {
            $pair = explode('=', trim($piece), 2);

            if (count($pair) === 2) {
                $parts[$pair[0]] = $pair[1];
            }
        }

        if (! isset($parts['t'], $parts['v1']) || ! ctype_digit($parts['t'])) {
            return false;
        }

        $timestamp = (int) $parts['t'];

        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            return false;
        }

        return hash_equals(self::hash($payload, $secret, $timestamp), $parts['v1']);
    }
}
