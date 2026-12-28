<?php

namespace Tchoblond59\SSRollerShutter\Events;

use App\Sensor;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Tchoblond59\SSRollerShutter\Models\RollerShutterConfig;
use Tchoblond59\SSRollerShutter\Models\RollerShutterState;
use Tchoblond59\SSRollerShutter\Models\SSRollerShutter;

class SSRollerShutterEvent
{
    use Dispatchable, SerializesModels;

    public $roller_shutter;
    public $config;
    public $state;
    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(SSRollerShutter $roller_shutter, RollerShutterConfig $config, RollerShutterState $state)
    {
        $this->roller_shutter = $roller_shutter;
        $this->config = $config;
        $this->state = $state;
    }
}
