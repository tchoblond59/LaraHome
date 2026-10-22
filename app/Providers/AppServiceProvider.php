<?php

namespace App\Providers;

use App\Plugin;
use App\Widget;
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
        $this->app->bind(\SpotifyWebAPI\Session::class, function () {
            return new \SpotifyWebAPI\Session(
                (string) config('services.spotify.client_id'),
                (string) config('services.spotify.client_secret'),
                route('spotify_ok')
            );
        });
        $this->app->bind(\PhpMqtt\Client\MqttClient::class, function () {
            return new \PhpMqtt\Client\MqttClient(
                config('mqtt.host'),
                (int) config('mqtt.port')
            );
        });
    }
}
