<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $permissions = Permission::all();
        return Inertia::render('Management', ['section' => 'permission', 'action' => 'index', 'permissions' => $permissions]);
    }
    public function create()
    {
        return Inertia::render('Management', ['section' => 'permission', 'action' => 'create']);
    }

    public function store(Request $request)
    {
        $this->validate($request,['name' => 'required']);
        $permission = new Permission();
        $permission->name = $request->name;
        $permission->save();
        return redirect('/permission');
    }

    public function delete($id)
    {
        $permission =  Permission::findOrFail($id);
        $permission->delete();
        return redirect()->back();
    }

    public function edit($id)
    {
        $permission = Permission::findOrFail($id);
        return Inertia::render('Management', ['section' => 'permission', 'action' => 'update', 'permission' => $permission]);
    }

    public function update($id, Request $request)
    {
        $this->validate($request, ['name' => 'required']);
        $permission = Permission::findOrFail($id);
        $permission->name = $request->name;
        $permission->update();
        return redirect('/permission');
    }
}
