<?php

return [

    'path' => 'webhooks',

    'middleware' => ['web'],

    /*
     * Seconds between retries, by attempt number. Attempt 1 failing waits 60
     * seconds, attempt 2 waits 5 minutes, and after the last entry the
     * delivery is marked failed. Add or remove entries to change the shape.
     */
    'backoff' => [60, 300, 900, 3600, 21600],

    /*
     * HTTP timeout per attempt, in seconds.
     */
    'timeout' => 10,

    /*
     * Header the signature is sent in, and how far out of date a timestamp
     * may be before a receiver should reject it (seconds).
     */
    'signature_header' => 'X-Relay-Signature',
    'tolerance' => 300,

];
