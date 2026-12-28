<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class BroadcastServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (config('broadcasting.dashboard_enabled')) {
            require base_path('routes/channels.php');
        }
    }
}
