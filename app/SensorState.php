<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** Read-only projection of MySensors SET messages, maintained by the database. */
final class SensorState extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $casts = ['received_at' => 'datetime'];

    public static function lookupKey(int $node, int $child, int $type): string
    {
        return "$node:$child:$type";
    }
}
