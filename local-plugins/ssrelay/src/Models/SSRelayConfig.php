<?php

namespace Tchoblond59\SSRelay\Models;

use Illuminate\Database\Eloquent\Model;

class SSRelayConfig extends Model
{
    protected $table = "ssrelay_config";

    public $timestamps = false;

    protected $fillable = ['sensor_id', 'type', 'delay'];

    public static function getFromSensor($sensor_id)
    {
        return static::firstOrCreate(['sensor_id' => $sensor_id], ['type' => 'default']);
    }
}
