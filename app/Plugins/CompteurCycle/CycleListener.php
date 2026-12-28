<?php

namespace App\Plugins\CompteurCycle;

use App\Devices\CycleCounter;
use App\Events\MSMessageEvent;
use App\Plugin;
use Illuminate\Support\Facades\DB;
use UgoWarembourg\Compteurcycle\Models\CompteurCycle;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleConfig;
use UgoWarembourg\Compteurcycle\Models\CompteurCycleErreur;

final class CycleListener
{
    // Keep the historical state IDs referenced by installed configurations.
    private const STATES = [
        24 => [3, 'Ouverture'], 25 => [4, 'Fermeture'], 27 => [2, 'Ouverte'],
        28 => [1, 'Fermée'], 100 => [5, 'Erreur'],
    ];

    public function handle(MSMessageEvent $event): void
    {
        $type = (int) $event->type;
        if ((int) $event->commande !== 1 || (! isset(self::STATES[$type]) && $type !== 203)
            || ! Plugin::isEnabled(CompteurCyclePlugin::ID)) {
            return;
        }
        if ($type === 203 && (! ctype_digit((string) $event->valeur) || (int) $event->valeur > 2147483647)) {
            return;
        }
        $sensor = CycleCounter::where('node_address', $event->node_address)
            ->where('sensor_address', $event->sensor_adress)
            ->whereIn('classname', [CompteurCyclePlugin::TYPE, CompteurCycle::class, '\\'.CompteurCycle::class])->first();
        if (! $sensor) {
            return;
        }

        $resync = DB::transaction(function () use ($sensor, $type, $event) {
            $config = CompteurCycleConfig::where('sensor_id', $sensor->id)->lockForUpdate()->first();
            if (! $config) {
                return null;
            }

            $resync = null;
            if ($type === 203) {
                $count = (int) $event->valeur;
                if ($count < $config->nb_cycles) {
                    // After a hardware reset the device reports cycles since restart.
                    $count += $config->nb_cycles;
                    if ($count > 2147483647) {
                        return null;
                    }
                    $resync = $count;
                }
                $config->nb_cycles = $count;
            } else {
                [$id, $name] = self::STATES[$type];
                DB::table('compteur_cycle_states')->insertOrIgnore(['id' => $id, 'name' => $name, 'image' => '']);
                $config->compteur_cycle_state_id = $id;
                if ($type === 100) {
                    $error = new CompteurCycleErreur();
                    $error->sensor_id = $sensor->id;
                    $error->erreur = 'La porte est en erreur';
                    $error->save();
                }
            }
            $config->save();

            return $resync;
        });

        if ($resync !== null && ! config('plugins.preview')) {
            $sensor->sendCycle($resync);
        }
    }
}
