<?php

namespace Tchoblond59\SSCompteur\Controllers;

use App\Devices\DeviceRegistry;
use App\Http\Controllers\Controller;
use App\Plugin;
use App\Widget;
use Inertia\Inertia;
use Tchoblond59\SSCompteur\Models\SSCompteurHistory;
use Tchoblond59\SSCompteur\SSCompteurPlugin;

final class MeterController extends Controller
{
    public function __invoke(int $id, DeviceRegistry $devices)
    {
        $widget = Widget::with(['sensor', 'dashboard'])->findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        abort_unless(Plugin::isEnabled(SSCompteurPlugin::ID), 403);
        $name = $widget->sensor->classname;
        abort_unless($devices->supports($name) && $devices->type($name) === SSCompteurPlugin::TYPE, 404);

        return Inertia::render('DeviceSettings', [
            'kind' => 'meter',
            'widget' => $widget->only('id', 'sensor_id', 'name', 'dashboard_id'),
            'history' => SSCompteurHistory::consoByMonth($widget->sensor_id),
        ]);
    }
}
