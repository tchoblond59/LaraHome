<?php

namespace Tchoblond59\SSRelay\EventListener;

use App\Events\MSMessageEvent;
use App\Plugin;
use App\Sensor;
use Tchoblond59\SSRelay\Events\SSRelayEvent;
use Tchoblond59\SSRelay\Models\SSRelay;
use Tchoblond59\SSRelay\SSRelayPlugin;

final class SSRelayEventListener
{
    public function handle(MSMessageEvent $event): void
    {
        if ((int) $event->commande !== 1 || (int) $event->type !== 2 || ! Plugin::isEnabled(SSRelayPlugin::ID)) {
            return;
        }
        $sensor = Sensor::where('node_address', $event->node_address)
            ->where('sensor_address', $event->sensor_adress)
            ->whereIn('classname', [SSRelayPlugin::TYPE, SSRelay::class, '\\'.SSRelay::class])->first();
        if ($sensor) {
            event(new SSRelayEvent($sensor, $event->valeur));
        }
    }
}
