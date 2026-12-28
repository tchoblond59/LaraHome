<?php

namespace Tchoblond59\LaraLight;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Tchoblond59\LaraLight\Console\Commands\AutoSwitchOffCommand;

class LaraLightServiceProvider extends ServiceProvider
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
        if ($this->app->runningInConsole()) {
            $this->commands([
                AutoSwitchOffCommand::class,
            ]);
        }

        Event::listen('App\Events\MSMessageEvent', '\Tchoblond59\LaraLight\EventListener\LaraLightEventListener');

        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);
            $schedule->command('laralight:auto_switch_off')->everyMinute();
        });
    }

    /**
     * Register the application services.
     *
     * @return void
     */
    public function register(): void
    {
        $this->app->tag(LaraLightPlugin::class, \LaraHome\Contracts\Plugins\PluginInterface::class);
    }
}
