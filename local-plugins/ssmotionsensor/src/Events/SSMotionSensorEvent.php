<?php

namespace Tchoblond59\SSMotionSensor\Events;

use App\Sensor;

/** Internal compatibility event. Dashboard broadcasts use private channels. */
class SSMotionSensorEvent
{
    public function __construct(public Sensor $sensor, public $state, public $last_busy_text) {}
}
