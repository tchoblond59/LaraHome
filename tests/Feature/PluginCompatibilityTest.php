<?php

namespace Tests\Feature;

use App\Sensor;
use App\SensorFactory;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PluginCompatibilityTest extends TestCase
{
    public function testLaravelRegistersAllSensorPlugins(): void
    {
        foreach ([
            \Tchoblond59\LaraLight\LaraLightServiceProvider::class,
            \Tchoblond59\SSCompteur\SSCompteurServiceProvider::class,
            \Tchoblond59\SSMotionSensor\SSMotionSensorServiceProvider::class,
            \Tchoblond59\SSRelay\SSRelayServiceProvider::class,
            \Tchoblond59\SSRollerShutter\SSRollerShutterServiceProvider::class,
            \Tchoblond59\SSTemp\SSTempServiceProvider::class,
            \UgoWarembourg\Compteurcycle\CompteurcycleServiceProvider::class,
        ] as $provider) {
            $this->assertInstanceOf($provider, $this->app->getProvider($provider));
        }
    }

    public function testPluginModelsCanBeLoadedThroughSensorFactory()
    {
        foreach ([
            \Tchoblond59\LaraLight\Models\LaraLight::class,
            \Tchoblond59\SSCompteur\Models\SSCompteur::class,
            \Tchoblond59\SSMotionSensor\Models\SSMotionSensor::class,
            \Tchoblond59\SSRelay\Models\SSRelay::class,
            \Tchoblond59\SSRollerShutter\Models\SSRollerShutter::class,
            \Tchoblond59\SSTemp\Models\SSTemp::class,
            \UgoWarembourg\Compteurcycle\Models\CompteurCycle::class,
        ] as $model) {
            $this->assertInstanceOf(Sensor::class, SensorFactory::create($model));
        }
    }

    public function testAllControllerRouteActionsExist()
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (strpos($action, '@') === false) {
                continue;
            }
            list($controller, $method) = explode('@', $action, 2);
            $this->assertTrue(method_exists($controller, $method), $action);
        }
    }
}
