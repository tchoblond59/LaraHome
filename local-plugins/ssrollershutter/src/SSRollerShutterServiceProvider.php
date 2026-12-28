<?php

namespace Tchoblond59\SSRollerShutter;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class SSRollerShutterServiceProvider extends ServiceProvider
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
        Event::listen('App\Events\MSMessageEvent', '\Tchoblond59\SSRollerShutter\Listeners\SSRollerShutterListener');
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->tag(SSRollerShutterPlugin::class, \LaraHome\Contracts\Plugins\PluginInterface::class);
    }
}
