<?php

namespace Tchoblond59\SSRelay\Events;

use App\Sensor;

/** Internal compatibility event. Only private dashboard refreshes are broadcast. */
class SSRelayEvent
{
    public function __construct(public Sensor $sensor, public $state) {}
}
