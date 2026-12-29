<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

final class DashboardBroadcastController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless(config('broadcasting.dashboard_enabled'), 404);
        $request->validate([
            'channel_name' => ['required', 'string', 'regex:/^private-(?:dashboard\.[1-9][0-9]*|messages)$/D'],
            'socket_id' => ['required', 'string', 'regex:/^[0-9]+\.[0-9]+$/D'],
        ]);

        return Broadcast::connection('reverb')->auth($request);
    }
}
