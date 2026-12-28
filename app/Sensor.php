<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Sensor extends Model
{
    protected $table = 'sensors';

    public $timestamps = false;

    protected $fillable = ['id', 'node_address', 'sensor_address', 'name', 'device_type'];
}
