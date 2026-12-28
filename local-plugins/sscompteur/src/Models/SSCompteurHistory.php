<?php

namespace Tchoblond59\SSCompteur\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SSCompteurHistory extends Model
{
    protected $table = 'sscompteur_history';

    private static function monthlyAverage(int $sensorId, string $field): object
    {
        $month = (new self())->getConnection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";
        $totals = self::where('sensor_id', $sensorId)->selectRaw("SUM($field) as total")->groupByRaw($month);

        return DB::query()->fromSub($totals, 'months')->selectRaw("AVG(total) as avg_{$field}_by_month")->first();
    }

    private static function dailyAverage(int $sensorId, string $field, bool $byWeekday = false)
    {
        $alias = "avg_{$field}_by_day";
        $average = "SUM($field) / COUNT(DISTINCT DATE(created_at))";
        $query = self::where('sensor_id', $sensorId)->toBase();
        if (! $byWeekday) {
            return $query->selectRaw("$average as $alias")->first();
        }

        $day = (new self())->getConnection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%w', created_at) AS INTEGER) + 1"
            : 'DAYOFWEEK(created_at)';

        return $query->selectRaw("$day as day, $average as {$alias}_of_week")->groupByRaw($day)->orderBy('day')->get()->all();
    }

    public static function avgKwhByMonth($sensor_id)
    {
        return self::monthlyAverage($sensor_id, 'kwh');
    }

    public static function avgPrixByMonth($sensor_id)
    {
        return self::monthlyAverage($sensor_id, 'prix');
    }

    public static function avgKwhByDay($sensor_id)
    {
        return self::dailyAverage($sensor_id, 'kwh');
    }

    public static function avgPrixByDay($sensor_id)
    {
        return self::dailyAverage($sensor_id, 'prix');
    }

    public static function avgKwhByDayOfWeek($sensor_id)
    {
        return self::dailyAverage($sensor_id, 'kwh', true);
    }

    public static function avgPrixByDayOfWeek($sensor_id)
    {
        return self::dailyAverage($sensor_id, 'prix', true);
    }

    public static function consoByMonth($sensor_id)
    {
        $start = now()->startOfYear();
        $month = (new self())->getConnection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', created_at) AS INTEGER)"
            : 'MONTH(created_at)';

        return self::where('sensor_id', $sensor_id)->where('created_at', '>=', $start)
            ->where('created_at', '<', $start->copy()->addYear())
            ->selectRaw("$month as month, SUM(kwh) as kwh, SUM(prix) as prix")
            ->groupByRaw($month)->orderBy('month')->toBase()->get()->all();
    }

    public static function getStats($sensor_id)
    {
        $a = (array) SSCompteurHistory::avgKwhByMonth($sensor_id);
        $b = (array) SSCompteurHistory::avgPrixByMonth($sensor_id);
        $c = (array) SSCompteurHistory::avgKwhByDay($sensor_id);
        $d = (array) SSCompteurHistory::avgPrixByDay($sensor_id);

        return array_merge($a,$b,$c,$d);
    }

    public static function monthlyTotals($ids)
    {
        $start = now()->startOfMonth();

        return self::whereIn('sensor_id', $ids)->where('created_at', '>=', $start)
            ->where('created_at', '<', $start->copy()->addMonth())
            ->selectRaw('sensor_id, SUM(kwh) as kwh, SUM(prix) as prix')
            ->groupBy('sensor_id')->toBase()->get()->keyBy('sensor_id');
    }

    public static function getMonthConso($sensor_id)
    {
        return self::monthlyTotals([$sensor_id])->values()->all();
    }
}
