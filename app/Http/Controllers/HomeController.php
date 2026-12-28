<?php

namespace App\Http\Controllers;

use App\Dashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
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
}
