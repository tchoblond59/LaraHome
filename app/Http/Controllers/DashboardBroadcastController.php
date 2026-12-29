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

        $broadcast = Broadcast::connection('reverb');
        $broadcast->auth($request); // Enforce the channel policy before signing the subscriber identity.

        return response($broadcast->getPusher()->authorizeChannel(
            $request->channel_name,
            $request->socket_id,
            json_encode(['user_id' => (string) $request->user()->getKey()], JSON_THROW_ON_ERROR),
        ))->header('Content-Type', 'application/json');
    }
}
