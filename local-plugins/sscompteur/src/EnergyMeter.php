<?php

namespace Tchoblond59\SSCompteur;

use App\Devices\LoadsDashboardReadings;
use App\Sensor;
use Illuminate\Support\Collection;
use LaraHome\Contracts\Data\DeviceState;
use LaraHome\Contracts\Devices\HasState;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;

final readonly class EnergyMeter implements HasState, LoadsDashboardReadings
{
    public function __construct(private Sensor $sensor, private ?Collection $readings = null) {}

    public function id(): string
    {
        return (string) $this->sensor->id;
    }

    public static function readings(Collection $sensorIds): Collection
    {
        return SSCompteurHistory::monthlyTotals($sensorIds);
    }

    public function state(): DeviceState
    {
        $rows = $this->readings ?? self::readings(collect([$this->sensor->id]));
        $total = $rows->get($this->sensor->id);

        return new DeviceState($this->id(), [
            'kwh' => (float) ($total?->kwh ?? 0),
            'cost' => round((float) ($total?->prix ?? 0), 2),
        ]);
    }
}
