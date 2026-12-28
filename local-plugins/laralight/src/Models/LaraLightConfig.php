<?php

namespace Tchoblond59\LaraLight\Models;

use Illuminate\Database\Eloquent\Model;
use App\SensorState;
use App\Sensor;

class LaraLightConfig extends Model
{
    public $table = 'll_configs';

    public $timestamps = false;

    private $lux = 0;

    protected $casts = ['on_since' => 'datetime'];

    public function sensor()
    {
        return $this->belongsTo('Tchoblond59\LaraLight\Models\LaraLight', 'relay_id');
    }

    public function pir_sensor()
    {
        return $this->belongsTo('App\Sensor', 'pir_sensor_id');
    }

    public function lux_sensor()
    {
        return $this->belongsTo('App\Sensor', 'light_sensor_id');
    }

    public function periodsConfig()
    {
        return $this->hasMany('Tchoblond59\LaraLight\Models\PeriodConfig');
    }

    public function periods()
    {
        return $this->belongsToMany('Tchoblond59\LaraLight\Models\Period', 'll_periods_configs', 'configuration_id', 'll_periods_levels_id');
    }

    public function loadLightSensorValue(): bool
    {
        $sensor = $this->lux_sensor;
        $value = $sensor ? SensorState::currentValue($sensor->node_address, $sensor->sensor_address, 37) : null;
        if (! is_numeric($value)) {
            return false;
        }

        $this->lux = (float) $value;

        return true;
    }

    public function getLux()
    {
        return $this->lux;
    }
}
