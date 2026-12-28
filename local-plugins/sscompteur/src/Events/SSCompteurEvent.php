<?php

namespace Tchoblond59\SSCompteur\Events;

use App\Sensor;

class SSCompteurEvent
{
    public function __construct(public Sensor $sensor, public array $conso) {}
}
