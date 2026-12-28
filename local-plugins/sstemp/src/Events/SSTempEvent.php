<?php

namespace Tchoblond59\SSTemp\Events;

use App\Sensor;

/** Internal compatibility event. Dashboard broadcasts use private channels. */
class SSTempEvent
{
    public function __construct(public Sensor $sensor, public $type, public $value) {}
}
