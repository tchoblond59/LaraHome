<?php

namespace Tchoblond59\SSRollerShutter\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Tchoblond59\SSRollerShutter\Events\SSRollerShutterEvent;
use Tchoblond59\SSRollerShutter\Models\RollerShutterState;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;
use App\Events\MSMessageEvent;

class SSRollerShutterListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  MSMessageEvent $event
     * @return void
     */
    public function handle(MSMessageEvent $event)
    {
        $type = (int) $event->message->getType();
        if ((int) $event->message->getCommand() !== 1 || ! in_array($type, [3, 29, 30, 31], true)
            || ! \App\Plugin::isEnabled(\Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::ID)) {
            return;
        }
        if ($type === 3 && ! preg_match('/^(?:[0-9]{1,2}|100)$/D', (string) $event->message->getMessage())) {
            return;
        }
        $sensor = SSRollerShutter::where('node_address', '=', $event->message->getNodeId())
            ->where('sensor_address', $event->message->getChildId())
            ->whereIn('classname', [\Tchoblond59\SSRollerShutter\SSRollerShutterPlugin::TYPE, SSRollerShutter::class, '\\'.SSRollerShutter::class])->first();
        if (! $sensor) {
            return;
        }

        $config = $sensor->ensureConfig();
        if ($type === 3) {
            $config->percent = (int) $event->message->getMessage();
        } else {
            $config->roller_shutter_state_id = RollerShutterState::where('message_type', $type)->firstOrFail()->id;
        }
        $config->save();
        event(new SSRollerShutterEvent($sensor, $config, $config->state));
    }
}
