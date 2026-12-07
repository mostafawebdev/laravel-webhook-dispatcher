<?php

namespace Mostafawebdev\WebhookDispatcher\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Delivery extends Model
{
    protected $table = 'webhook_deliveries';

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'next_attempt_at' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Delivery $delivery) {
            $delivery->uuid ??= (string) Str::uuid();
        });
    }

    public function endpoint(): BelongsTo
    {
        return $this->belongsTo(Endpoint::class, 'endpoint_id');
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replay_of');
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'delivered' => 'Delivered',
            'failed' => 'Failed',
            default => 'Pending',
        };
    }

    public function bodyPreview(): string
    {
        return Str::limit(trim((string) $this->response_body), 160);
    }
}
