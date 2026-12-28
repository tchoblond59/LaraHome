<?php

namespace Tchoblond59\SSTemp\EventListener;

use App\Events\MSMessageEvent;
use App\Plugin;
use Tchoblond59\SSTemp\Events\SSTempEvent;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tchoblond59\SSTemp\SSTempPlugin;

class SSTempEventListener
{
    public function handle(MSMessageEvent $event): void
    {
        $message = $event->message;
        $type = (int) $message->getType();
        if ((int) $message->getCommand() !== 1 || ! in_array($type, [0, 1], true)
            || ! Plugin::isEnabled(SSTempPlugin::ID)) {
            return;
        }

        $sensor = SSTemp::where('node_address', $message->getNodeId())
            ->where('sensor_address', $message->getChildId())
            ->whereIn('classname', [SSTempPlugin::TYPE, SSTemp::class, '\\'.SSTemp::class])
            ->first();
        if (! $sensor) {
            return;
        }

        event(new SSTempEvent($sensor, $type === 0 ? 'temp' : 'hum', $message->getMessage()));
        if ($type === 0) {
            $sensor->config?->sendAlert();
        }
    }
}
