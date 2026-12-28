<?php

namespace App\Plugins\CompteurCycle;

use App\Devices\CycleCounter;
use App\Events\MSMessageEvent;
use Composer\InstalledVersions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use LaraHome\Contracts\Plugins\PluginInterface;
use UgoWarembourg\Compteurcycle\Models\CompteurCycle;

final class CycleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(CompteurCyclePlugin::class, PluginInterface::class);
        $this->app->bind(CompteurCycle::class, CycleCounter::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(InstalledVersions::getInstallPath(CompteurCyclePlugin::ID).'/src/migrations');
        Event::listen(MSMessageEvent::class, CycleListener::class);
    }
}
