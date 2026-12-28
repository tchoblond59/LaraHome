<?php

namespace Tchoblond59\SSMotionSensor;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;

class SSMotionSensorServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * @return void
     */
    public function boot()
    {
        //$this->loadMigrationsFrom(__DIR__.'/migrations');

        Event::listen('App\Events\MSMessageEvent', '\Tchoblond59\SSMotionSensor\EventListener\SSMotionSensorEventListener');
    }

    public function register()
    {

    }
}
