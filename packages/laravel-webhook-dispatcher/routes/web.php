<?php

use Illuminate\Support\Facades\Route;
use Mostafawebdev\WebhookDispatcher\Http\Controllers\WebhookController;

Route::middleware(config('webhooks.middleware', ['web']))
    ->prefix(config('webhooks.path', 'webhooks'))
    ->name('webhooks.')
    ->group(function () {
        Route::get('/', [WebhookController::class, 'index'])->name('index');
        Route::get('/deliveries/{delivery}', [WebhookController::class, 'delivery'])->name('delivery');
        Route::post('/deliveries/{delivery}/replay', [WebhookController::class, 'replay'])->name('replay');
        Route::get('/{endpoint}', [WebhookController::class, 'show'])->name('show');
        Route::post('/{endpoint}/toggle', [WebhookController::class, 'toggle'])->name('toggle');
        Route::post('/{endpoint}/test', [WebhookController::class, 'test'])->name('test');
    });
