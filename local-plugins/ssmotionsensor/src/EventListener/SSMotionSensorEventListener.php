<?php

namespace Tchoblond59\SSMotionSensor\EventListener;

use App\Events\MSMessageEvent;
use App\Plugin;
use Tchoblond59\SSMotionSensor\Events\SSMotionSensorEvent;
use Tchoblond59\SSMotionSensor\Models\SSMotionSensor;
use Tchoblond59\SSMotionSensor\SSMotionSensorPlugin;

class SSMotionSensorEventListener
{
    public function handle(MSMessageEvent $event): void
    {
        $message = $event->message;
        if ((int) $message->getCommand() !== 1 || (int) $message->getType() !== 16
            || ! Plugin::isEnabled(SSMotionSensorPlugin::ID)) {
            return;
        }

        $sensor = SSMotionSensor::where('node_address', $message->getNodeId())
            ->where('sensor_address', $message->getChildId())
            ->whereIn('classname', [SSMotionSensorPlugin::TYPE, SSMotionSensor::class, '\\'.SSMotionSensor::class])
            ->first();
        if ($sensor) {
            $last = $sensor->getLastBusy()?->created_at?->diffForHumans() ?? 'Aucune détection';
            event(new SSMotionSensorEvent($sensor, $message->getMessage(), $last));
        }
    }
}
