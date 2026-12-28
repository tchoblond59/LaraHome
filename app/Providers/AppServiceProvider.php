<?php

namespace App\Providers;

use App\Devices\DeviceRegistry;
use App\Events\MSMessageEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use LaraHome\Contracts\Plugins\ProvidesMessageHandlers;
use LaraHome\Contracts\Plugins\ProvidesScheduledTasks;
use App\Plugins\PluginManager;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        $this->app->booted(function () {
            foreach ($this->app->make(PluginManager::class)->all() as $plugin) {
                if ($plugin instanceof ProvidesMessageHandlers) {
                    foreach ($plugin->messageHandlers() as $handler) {
                        Event::listen(MSMessageEvent::class, $handler);
                    }
                }
                if ($plugin instanceof ProvidesScheduledTasks && $this->app->runningInConsole()) {
                    $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($plugin) {
                        foreach ($plugin->scheduledTasks() as $command => $cron) {
                            $schedule->command($command)->cron($cron);
                        }
                    });
                }
            }
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->scoped(PluginManager::class, function ($app) {
            $plugins = [];
            foreach (config('plugins.providers') as $provider) {
                $plugins[] = $app->make($provider);
            }

            foreach ($app->tagged(\LaraHome\Contracts\Plugins\PluginInterface::class) as $plugin) {
                $plugins[] = $plugin;
            }

            return new PluginManager(...$plugins);
        });
        $this->app->scoped(DeviceRegistry::class);

        $this->app->bind(\SpotifyWebAPI\Session::class, function () {
            return new \SpotifyWebAPI\Session(
                (string) config('services.spotify.client_id'),
                (string) config('services.spotify.client_secret'),
                route('spotify_ok')
            );
        });
        $this->app->bind(\PhpMqtt\Client\Contracts\MqttClient::class, function ($app) {
            // Existing plugin integrations can still supply the previous container key.
            if ($app->bound('PhpMqtt\Client\MqttClient')) {
                return $app->make('PhpMqtt\Client\MqttClient');
            }

            return new \PhpMqtt\Client\Mqtt3Client(
                config('mqtt.host'),
                (int) config('mqtt.port')
            );
        });
    }
}
