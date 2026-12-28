<?php

namespace App\Devices;

use Illuminate\Support\Collection;

interface LoadsDashboardReadings
{
    /** Return a snapshot keyed by sensor ID for all widgets of this type. */
    public static function readings(Collection $sensorIds): Collection;
}
