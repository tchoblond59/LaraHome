<?php

namespace Tchoblond59\SSRelay;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class SSRelayServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/migrations');
        Event::listen('App\Events\MSMessageEvent', '\Tchoblond59\SSRelay\EventListener\SSRelayEventListener');
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
    }
}
