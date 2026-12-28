<?php

namespace App\Http\Controllers;

use App\Command;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CommandController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except('playShortcut');
    }

    public function index()
    {
        return Inertia::render('Automation', ['section' => 'commands', 'action' => 'index', 'commands' => Command::all()]);
    }

    public function play($id, Request $request)
    {
        $command = Command::findOrFail($id);
        abort_if(config('plugins.preview'), 403);
        $command->play();
        return request()->header('X-Inertia') ? back() : response()->json('ok');
    }

    public function createShortcut(Request $request)
    {
        $this->validate($request, [
            'id' => 'required'
        ]);
        $command = Command::findOrFail($request->id);
        $command->url = \Illuminate\Support\Str::random(50);
        $command->save();
        return redirect()->back();
    }

    public function playShortcut($random)
    {
        $command = Command::where('url', '=', $random)->first();
        if($command != null)
        {
            abort_if(config('plugins.preview'), 403);
            $command->play();
        }
        return request()->header('X-Inertia') ? back() : response()->json('ok');
    }

    public function delete($id, Request $request)
    {
        $command = Command::findOrFail($id);
        $command->commandable->delete();
        $command->delete();
        return redirect()->back();
    }

    public function enable($id, Request $request)
    {
        $command = Command::findOrFail($id);
        $command->enable = $request->has('enable_command');
        $command->save();
        return request()->header('X-Inertia') ? back() : response()->json('ok');
    }

    public function edit($id)
    {
        $command = Command::findOrFail($id);
        return Inertia::render('Automation', ['section' => 'commands', 'action' => 'edit',
            'command' => $command,
        ]);
    }

    public function update($id, Request $request)
    {
        $this->validate($request, [
            'name' => 'required|min:1|max:255',
        ]);
        $command = Command::findOrFail($id);
        $command->cron = $request->cron;
        $command->name = $request->name;
        $command->save();
        return redirect()->back();
    }
}
