<?php

namespace Tests\Fixtures;

class RecordingLight extends \App\Sensor
{
    public static $levels = [];

    public function setLevel($level, $force = false)
    {
        self::$levels[$this->id] = $level;
    }
}
