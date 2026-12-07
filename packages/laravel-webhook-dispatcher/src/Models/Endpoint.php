<?php

namespace Mostafawebdev\WebhookDispatcher\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Endpoint extends Model
{
    protected $table = 'webhook_endpoints';

    protected $guarded = [];

    protected $casts = [
        'events' => 'array',
        'active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Endpoint $endpoint) {
            $endpoint->secret ??= Str::random(48);
        });
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class, 'endpoint_id');
    }

    public function listensTo(string $event): bool
    {
        return in_array('*', $this->events ?? [], true) || in_array($event, $this->events ?? [], true);
    }

    public function maskedSecret(): string
    {
        return substr($this->secret, 0, 6).str_repeat('•', 12).substr($this->secret, -4);
    }

    public function host(): string
    {
        return parse_url($this->url, PHP_URL_HOST) ?: $this->url;
    }
}
