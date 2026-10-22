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
        if ($event->message->getCommand() != 1) {
            return;
        }
        $sensor = SSRollerShutter::where('node_address', '=', $event->message->getNodeId())
            ->where('sensor_address', $event->message->getChildId())
            ->whereIn('classname', [SSRollerShutter::class, '\\'.SSRollerShutter::class])->first();
        if($sensor)
        {
            //\Log::info('Roller Shutter message type '.$event->message->getType());
            $state = RollerShutterState::where('message_type', $event->message->getType())->first();
            $config = $sensor->ensureConfig();
            if($event->message->getType() == 3)//Send percent
            {
                $percent = $event->message->getMessage();
                $config->percent = $percent;
            }
            else if($state)
            {
                $config->roller_shutter_state_id = $state->id;
            }
            $config->save();
            $event = new SSRollerShutterEvent($sensor, $sensor->config, $sensor->config->state);
            event($event);
        }
    }
}
