<?php

namespace Mostafawebdev\WebhookDispatcher;

use Illuminate\Support\ServiceProvider;
use Mostafawebdev\WebhookDispatcher\Support\Dispatcher;

class WebhookServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/webhooks.php', 'webhooks');

        $this->app->singleton(Dispatcher::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'webhooks');

        if (filled(config('webhooks.path'))) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/webhooks.php' => config_path('webhooks.php'),
            ], 'webhooks-config');
        }
    }
}
