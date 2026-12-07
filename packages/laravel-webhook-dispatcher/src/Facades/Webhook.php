<?php

namespace Mostafawebdev\WebhookDispatcher\Facades;

use Illuminate\Support\Facades\Facade;
use Mostafawebdev\WebhookDispatcher\Support\Dispatcher;

/**
 * @method static array send(string $event, array $payload)
 * @method static \Mostafawebdev\WebhookDispatcher\Models\Delivery replay(\Mostafawebdev\WebhookDispatcher\Models\Delivery $delivery)
 *
 * @see Dispatcher
 */
class Webhook extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Dispatcher::class;
    }
}
