<?php
/**
 * Created by PhpStorm.
 * User: julien
 * Date: 25/10/18
 * Time: 14:21
 */

namespace Tchoblond59\SSMotionSensor\Models;
use App\Message;
use App\SensorState;
use App\Sensor;

class SSMotionSensor extends Sensor
{

    public function getLastBusy()
    {
        $last_busy = Message::where('node_address', $this->node_address)
            ->where('sensor_address', $this->sensor_address)
            ->where('type', 16)
            ->where('command', 1)
            ->where('value', 1)
            ->orderBy('created_at', 'desc')->orderBy('id', 'desc')
            ->first();
        return $last_busy;
    }

    public function getBatteryLevel(): string|int
    {
        return SensorState::currentValue($this->node_address, 255, 0, 3) ?? -1;
    }

    public function getState(): string|int
    {
        return SensorState::currentValue($this->node_address, $this->sensor_address, 16) ?? -1;
    }
}
