<?php

namespace Tchoblond59\LaraLight\Events;

use App\Sensor;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Tchoblond59\LaraLight\Models\LaraLight;
use Tchoblond59\LaraLight\Models\LaraLightConfig;

class LaraLightEvent
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @return void
     */

    public $level=0;
    public $sensor;
    public $config;

    public function __construct(Sensor $sensor, $level, LaraLightConfig $config)
    {
        $this->sensor = $sensor;
        $this->level = $level;
        $this->config = $config;
    }
}
