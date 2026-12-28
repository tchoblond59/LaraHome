<?php

namespace App\Http\Controllers;

use App\Widget;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WidgetController extends Controller
{
    public function edit($id)
    {
        $widget = Widget::findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        return Inertia::render('Management', ['section' => 'widgets', 'action' => 'edit',
            'widget' => $widget,
        ]);
    }

    public function update($id, Request $request)
    {
        $widget = Widget::findOrFail($id);
        $this->authorize('show', $widget->dashboard);
        $request->validate(['name' => 'required|string|max:191']);
        $widget->name = $request->name;
        $widget->save();
        return redirect()->back();
    }
}
