<?php

namespace App\Http\Controllers;

use App\Events\MSMessageEvent;
use App\Message;
use App\Mqtt\MSMessage;
use App\Dashboards\DashboardRealtime;
use Illuminate\Http\Request;
use App\Dashboard;
use Inertia\Inertia;
class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth')->except('api');
    }

    public function index(Request $request)
    {
        $dashboards = Dashboard::where('user_id', $request->user()->id)
            ->select(['id', 'name'])
            ->withCount(['widgets', 'scenarioWidgets'])
            ->orderBy('id')
            ->get();

        if ($dashboards->containsOneItem() && ! $request->hasAny(['list', 'create'])) {
            return redirect()->route('dashboard', ['id' => $dashboards->first()->id]);
        }

        return Inertia::render('Home', [
            'dashboards' => $dashboards,
            'csrf' => csrf_token(),
            'userName' => $request->user()->name,
        ]);
    }

    public function api($api_id, Request $request, DashboardRealtime $live)
    {
        $reponse = ["status" => "nok"];
        if (is_string(config('services.events.id')) && config('services.events.id') !== ''
            && hash_equals(config('services.events.id'), (string) $api_id))
        {
            if (is_string(config('services.events.key')) && config('services.events.key') !== ''
                && is_string($request->input('api_key'))
                && hash_equals(config('services.events.key'), $request->input('api_key'))) {
                $message = new Message();
                $message->node_address = $request->node_id;
                $message->sensor_address = $request->child_sensor_id;
                $message->command = $request->command;
                $message->ack = $request->ack;
                $message->type = $request->type;
                $message->value = $request->payload;

                    $message->save();
                    $reponse = ["status" => "ok"];

                    //Dispatch the event to the subscribers
                    $MsMessage = new MSMessage($message->id);
                    event(new MSMessageEvent($MsMessage, $message->id));
                    $live->reading((int) $message->node_address, (int) $message->sensor_address);
            }
        }
        return json_encode($reponse);
    }
}
