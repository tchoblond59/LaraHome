<?php

namespace Tests\Feature;

use App\Sensor;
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
            \Tchoblond59\CompteurCycle\CompteurCycleServiceProvider::class,
        ] as $provider) {
            $this->assertInstanceOf($provider, $this->app->getProvider($provider));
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
