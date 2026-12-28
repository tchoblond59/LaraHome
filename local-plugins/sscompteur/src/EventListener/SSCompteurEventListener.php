<?php

namespace Tchoblond59\SSCompteur\EventListener;

use App\Events\MSMessageEvent;
use App\Plugin;
use App\Sensor;
use Tchoblond59\SSCompteur\Events\SSCompteurEvent;
use Tchoblond59\SSCompteur\Models\SSCompteur;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use Tchoblond59\SSCompteur\SSCompteurPlugin;

class SSCompteurEventListener
{
    public function handle(MSMessageEvent $event): void
    {
        if ((int) $event->commande !== 1 || (int) $event->type !== config('plugins.meter_type', 18)
            || ! is_numeric($event->valeur) || ! is_finite((float) $event->valeur)
            || ! Plugin::isEnabled(SSCompteurPlugin::ID)) {
            return;
        }

        $sensor = Sensor::where('node_address', $event->node_address)
            ->where('sensor_address', $event->sensor_adress)
            ->whereIn('classname', [SSCompteurPlugin::TYPE, SSCompteur::class, '\\'.SSCompteur::class])->first();
        if (! $sensor) {
            return;
        }

        $reading = new SSCompteurHistory();
        $reading->sensor_id = $sensor->id;
        $reading->kwh = (float) $event->valeur;
        $reading->prix = $reading->kwh * config('plugins.meter_price', 0.14490);
        $reading->save();
        $totals = SSCompteurHistory::getMonthConso($sensor->id);
        if ($totals) {
            $totals[0]->prix = round($totals[0]->prix, 2);
        }
        event(new SSCompteurEvent($sensor, $totals));
    }
}
