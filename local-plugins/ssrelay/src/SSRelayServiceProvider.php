<?php

namespace Tchoblond59\SSRelay;

use App\Events\MSMessageEvent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use LaraHome\Contracts\Plugins\PluginInterface;
use Tchoblond59\SSRelay\EventListener\SSRelayEventListener;

class SSRelayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(SSRelayPlugin::class, PluginInterface::class);
        $this->app->bind(Relay::class, function ($app, array $parameters) {
            $sensor = $parameters['sensor'];
            $adapter = new MySensorsRelay($sensor, $parameters['readings'] ?? null);

            return new Relay((string) $sensor->id, $adapter, $adapter);
        });
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');
        $this->loadMigrationsFrom(__DIR__.'/migrations');
        Event::listen(MSMessageEvent::class, SSRelayEventListener::class);
    }
}
