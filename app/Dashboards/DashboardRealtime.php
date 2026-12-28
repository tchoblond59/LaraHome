<?php

namespace App\Dashboards;

use App\Widget;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Log;
use Throwable;

final class DashboardRealtime
{
    public function refresh(int $board): void
    {
        $this->publish([$board], ['type' => 'refresh']);
    }

    public function reading(int $node, int $child): void
    {
        if (!config('broadcasting.dashboard_enabled')) {
            return;
        }

        $boards = Widget::whereHas('sensor', fn ($query) => $query
            ->where('node_address', $node)->where('sensor_address', $child))
            ->distinct()->pluck('dashboard_id');

        $this->publish($boards->all(), ['type' => 'refresh']);
    }

    public function simulation(int $board, array $effects): void
    {
        $this->publish([$board], ['type' => 'simulation', 'effects' => $effects]);
    }

    private function publish(array $ids, array $payload): void
    {
        if (!$ids || !config('broadcasting.dashboard_enabled')) {
            return;
        }

        // A failed push must not cause a client to retry an already executed command.
        try {
            $channels = array_map(fn ($id) => new PrivateChannel("dashboard.$id"), $ids);
            $socket = request()->header('X-Socket-ID');
            if (is_string($socket) && preg_match('/^[0-9]+\.[0-9]+$/D', $socket)) {
                $payload['socket'] = $socket;
            }
            Broadcast::connection('reverb')->broadcast($channels, 'dashboard.changed', $payload);
        } catch (Throwable $error) {
            Log::warning('Dashboard push failed', ['exception' => $error::class]);
        }
    }
}
