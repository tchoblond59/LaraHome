<?php

namespace App\Dashboards;

use App\Dashboard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WidgetLayout
{
    public const ICONS = [
        'bulb', 'lamp', 'sun', 'moon', 'blinds', 'door', 'garage', 'home',
        'sofa', 'bed', 'kitchen', 'bath', 'tree', 'fan', 'plug', 'bolt',
        'temperature', 'camera', 'lock', 'car', 'music', 'heart', 'star', 'water',
    ];

    public function save(Dashboard $board, array $rows): void
    {
        DB::transaction(function () use ($board, $rows) {
            $widgets = $board->widgets()->lockForUpdate()->get()->keyBy('id');
            $ids = array_column($rows, 'id');
            if (count($ids) !== $widgets->count() || array_diff($ids, $widgets->keys()->all())) {
                throw ValidationException::withMessages([
                    'layout' => 'La liste des widgets a changé. Recharge le tableau avant de réessayer.',
                ]);
            }

            foreach ($rows as $position => $row) {
                $widget = $widgets->get($row['id']);
                $widget->position = $position;
                $widget->width = $row['width'];
                $widget->height = $row['height'];
                $widget->icon = $row['icon'];
                $widget->color = $row['color'];
                if ($widget->isDirty()) {
                    $widget->save();
                }
            }
        });
    }
}
