<?php

namespace App\Providers;

use App\Devices\DeviceRegistry;
use App\Plugins\LegacyPlugin;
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
            foreach (config('plugins.legacy') as $id => [$type, $model]) {
                $plugins[] = new LegacyPlugin($id, $type, $model);
            }
            foreach (config('plugins.providers') as $provider) {
                $plugins[] = $app->make($provider);
            }

            foreach ($app->tagged(\LaraHome\Contracts\Plugins\PluginInterface::class) as $plugin) {
                $plugins[] = $plugin;
            }

            return new PluginManager(...$plugins);
        });
        $this->app->scoped(DeviceRegistry::class);
        $this->app->bind(\UgoWarembourg\Compteurcycle\Models\CompteurCycle::class, \App\Devices\CycleCounter::class);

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
