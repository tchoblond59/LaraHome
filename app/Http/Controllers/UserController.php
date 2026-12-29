<?php

namespace App\Http\Controllers;

use App\Services\UserAccounts;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(private UserAccounts $accounts)
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $users = $this->accounts->listing()->get();
        return Inertia::render('Management', ['section' => 'user', 'action' => 'index', 'users' => $users]);
    }

    public function create()
    {
        return Inertia::render('Management', ['section' => 'user', 'action' => 'create']);
    }

    public function store(Request $request)
    {
        $this->validate($request,[
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required'
        ]);
        $user = new User();
        $user->name = $request->name;
        $user->email = $request->email;
        $user->password = \Hash::make($request->password);
        $user->save();
        return redirect('/user');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $this->authorize('edit', $user);
        $roles_array = $user->roles->pluck('id')->toArray();
        $roles = auth()->user()->hasRole('admin') ? Role::whereNotIn('id', $roles_array)->get(['id', 'name']) : [];
        return Inertia::render('Management', ['section' => 'user', 'action' => 'edit', 'user' => $user->only('id', 'name', 'email', 'roles'),
        'roles' => $roles]);
    }

    public function update($id, Request $request)
    {
        $user = User::findOrFail($id);
        $this->authorize('edit', $user);
        $request->validate([
            'name' => 'required|string',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user)],
        ]);
        $user->name = $request->name;
        $user->email = $request->email;
        if($request->has('password') && !empty($request->password))
            $user->password = \Hash::make($request->password);
        $user->save();
        return redirect()->back();
    }

    public function status(int $id, Request $request)
    {
        $request->validate(['active' => 'required|boolean']);
        $active = $request->boolean('active');
        $this->accounts->status($id, $active);

        return back()->with('status', ($active ? 'Compte réactivé.' : 'Compte désactivé.').' '.session('realtime_warning'));
    }

    public function delete(int $id, Request $request)
    {
        $data = $request->validate([
            'confirmation' => 'required|string',
            'counts' => 'required|array:dashboards,widgets,scenario_widgets,alerts|required_array_keys:dashboards,widgets,scenario_widgets,alerts',
            'counts.*' => 'required|integer|min:0',
        ]);
        $this->accounts->delete($id, $data['confirmation'], $data['counts']);

        return back()->with('status', 'Compte supprimé définitivement. '.session('realtime_warning'));
    }

    public function addRole($id, Request $request)
    {
        $this->authorize('addRole', User::class);
        $this->validate($request, ['role' => 'required|exists:roles,id']);
        $role = Role::findOrFail($request->role);
        $user = User::findOrFail($id);
        $user->assignRole($role->name);
        return redirect()->back();
    }

    public function deleteRole($id, Request $request)
    {
        $this->authorize('deleteRole', User::class);
        $this->validate($request, ['role_id' => 'required|integer|exists:roles,id']);
        $this->accounts->removeRole($id, $request->integer('role_id'));
        return redirect()->back();
    }
}
