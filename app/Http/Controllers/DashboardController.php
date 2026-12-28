<?php

namespace App\Http\Controllers;

use App\Dashboard;
use App\Dashboards\DashboardRealtime;
use App\Dashboards\WidgetData;
use App\Dashboards\WidgetLayout;
use Illuminate\Validation\Rule;
use App\Scenario;
use App\Sensor;
use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardRealtime $live)
    {
        $this->middleware('auth');
    }

    private function board(int $id): Dashboard
    {
        $dashboard = Dashboard::findOrFail($id);
        $this->authorize('show', $dashboard);

        return $dashboard;
    }

    public function show(int $id, WidgetData $data, Request $request)
    {
        $board = $this->board($id);

        return Inertia::render('Dashboard', [
            'board' => $board->only('id', 'name'),
            'userName' => $request->user()->name,
            'csrf' => csrf_token(),
            'preview' => config('plugins.preview'),
            'reverbKey' => config('broadcasting.dashboard_enabled') ? config('broadcasting.connections.reverb.key') : null,
            'widgets' => fn () => $data->collect($board->widgets()->with('sensor')
                ->orderByRaw('position IS NULL')->orderBy('position')->orderBy('id')->get()),
            'scenes' => fn () => $board->scenarioWidgets()->with('scenario')->get()
                ->filter(fn ($row) => $row->scenario !== null)
                ->map(fn ($row) => [
                    'id' => $row->id, 'scenarioId' => $row->scenario_id,
                    'name' => $row->scenario->name, 'enabled' => (bool) $row->scenario->enable,
                ])->values(),
            'sensors' => fn () => Sensor::orderBy('name')->get(['id', 'name']),
            'scenarios' => fn () => Scenario::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function layout(int $id, Request $request, WidgetLayout $layout)
    {
        $board = $this->board($id);
        $data = $request->validate([
            'widgets' => ['required', 'array', 'list'],
            'widgets.*' => ['array:id,width,height,icon,color'],
            'widgets.*.id' => ['required', 'integer:strict', 'distinct'],
            'widgets.*.width' => ['required', 'integer:strict', 'between:1,4'],
            'widgets.*.height' => ['required', 'integer:strict', 'between:1,3'],
            'widgets.*.icon' => ['present', 'nullable', 'string', Rule::in(WidgetLayout::ICONS)],
            'widgets.*.color' => ['present', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
        ]);
        $layout->save($board, $data['widgets']);
        $this->live->refresh($id);

        return redirect()->route('dashboard', ['id' => $id]);
    }

    public function create()
    {
        return redirect()->route('home', ['create' => 1]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:191']);
        $board = new Dashboard();
        $board->name = $data['name'];
        $board->user_id = $request->user()->id;
        $board->save();

        return redirect()->route('home');
    }

    public function addWidget(int $id, Request $request)
    {
        $board = $this->board($id);
        $data = $request->validate(['sensor' => 'required|integer|exists:sensors,id', 'name' => 'required|string|max:191']);
        $widget = new Widget();
        $widget->sensor_id = $data['sensor'];
        $widget->name = $data['name'];
        $board->widgets()->save($widget);
        $this->live->refresh($id);

        return back();
    }

    public function deleteWidget(int $id, Request $request)
    {
        $board = $this->board($id);
        $data = $request->validate(['widget' => 'required|integer']);
        $board->widgets()->findOrFail($data['widget'])->delete();
        $this->live->refresh($id);

        return back();
    }

    public function addScenario(int $id, Request $request)
    {
        $board = $this->board($id);
        $data = $request->validate(['scenario' => 'required|integer|exists:scenarios,id']);
        $board->scenarios()->syncWithoutDetaching([$data['scenario']]);
        $this->live->refresh($id);

        return back();
    }

    public function deleteScenario(int $id, Request $request)
    {
        $board = $this->board($id);
        $data = $request->validate(['scenario' => 'required|integer']);
        $board->scenarioWidgets()->findOrFail($data['scenario'])->delete();
        $this->live->refresh($id);

        return back();
    }
}
