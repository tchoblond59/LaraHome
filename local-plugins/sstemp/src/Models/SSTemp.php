<?php

namespace Tchoblond59\SSTemp\Models;

use App\Sensor;

use App\Message;
use App\SensorState;
use Carbon\Carbon;
use DB;

class SSTemp extends Sensor
{

    public function getLastTemperature(): ?string
    {
        return SensorState::currentValue($this->node_address, $this->sensor_address, 0);
    }

    public function getTempStats()
    {
        $one_week_ago = Carbon::now()->subWeek();
        $hour = $this->getConnection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';
        $data = Message::select(DB::raw('avg(value) as temp_avg, DATE(created_at) as day, '.$hour.' as hour'))
            ->where('node_address', '=', $this->node_address)
            ->where('sensor_address', '=', $this->sensor_address)
            ->where('command', '=', 1)
            ->where('type', 0)
            ->whereDate('created_at', '>=', $one_week_ago)
            ->groupBy('day', 'hour')->orderBy('day')->orderBy('hour')
            ->get();
        return $data;
    }

    public function config()
    {
        return $this->hasOne(SSTempConfig::class, 'sensor_id');
    }
}