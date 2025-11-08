<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Config::set('queue.default', 'redis');
        Config::set('database.redis.client', 'predis');
        Config::set('queue.connections.redis.queue', 'default');
    }
}
