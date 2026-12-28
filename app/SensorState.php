<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Read-only projection of MySensors readings, maintained by the database. */
final class SensorState extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $casts = ['received_at' => 'datetime'];

    public static function currentValue(int $node, int $child, int $type, int $command = 1): ?string
    {
        return self::query()->where('node_address', $node)->where('sensor_address', $child)
            ->where('command', $command)->where('type', $type)->value('value');
    }

    public static function reading(Sensor $sensor, int $type, ?\Illuminate\Support\Collection $readings = null): ?self
    {
        if ($readings !== null) {
            return $readings->get(self::lookupKey($sensor->node_address, $sensor->sensor_address, $type));
        }

        return self::where('node_address', $sensor->node_address)
            ->where('sensor_address', $sensor->sensor_address)
            ->where('command', 1)->where('type', $type)->first();
    }

    public static function lookupKey(int $node, int $child, int $type): string
    {
        return "$node:$child:$type";
    }
}
