<?php

namespace App\Services;

use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Throwable;

final class UserAccounts
{
    public function listing(): Builder
    {
        $users = User::select('id', 'name', 'email', 'is_active')->with('roles:id,name');
        $users->selectSub(DB::table('dashboards')->whereColumn('user_id', 'users.id')->selectRaw('count(*)'), 'dashboards');
        foreach (['widgets', 'scenario_widgets'] as $table) {
            $users->selectSub(DB::table($table)->join('dashboards', 'dashboards.id', '=', "$table.dashboard_id")
                ->whereColumn('dashboards.user_id', 'users.id')->selectRaw('count(*)'), $table);
        }
        if (Schema::hasTable('sstemp_emails')) {
            $users->selectSub(DB::table('sstemp_emails')->whereColumn('sstemp_emails.email', 'users.email')
                ->selectRaw('count(*)'), 'alerts');
        }

        return $users;
    }

    public function status(int $id, bool $active): void
    {
        $this->manage($id, function (User $user) use ($active) {
            if ($user->is_active === $active) {
                return;
            }
            if (!$active) {
                $this->revoke($user);
                $user->session_version++;
                $user->remember_token = $user->api_token = null;
            }
            $user->is_active = $active;
            $user->saveOrFail();
        });
    }

    public function delete(int $id, string $email, array $counts): void
    {
        $this->manage($id, function (User $user) use ($email, $counts) {
            $ids = DB::table('dashboards')->where('user_id', $user->id)->lockForUpdate()->pluck('id');
            if ($email !== $user->email) {
                throw ValidationException::withMessages(['confirmation' => 'L’adresse ne correspond pas au compte.']);
            }
            $this->revoke($user);
            $removed = [
                'widgets' => DB::table('widgets')->whereIn('dashboard_id', $ids)->delete(),
                'scenario_widgets' => DB::table('scenario_widgets')->whereIn('dashboard_id', $ids)->delete(),
                'dashboards' => DB::table('dashboards')->whereIn('id', $ids)->delete(),
                'alerts' => Schema::hasTable('sstemp_emails')
                    ? DB::table('sstemp_emails')->where('email', $user->email)->delete() : 0,
            ];
            // Roll back if the confirmed impact changed while the dialog was open.
            if ($removed != $counts) {
                throw ValidationException::withMessages(['confirmation' => 'Les données ont changé. Vérifiez le bilan et confirmez à nouveau.']);
            }
            if (!$user->delete()) {
                throw new \RuntimeException('Suppression annulée.');
            }
        });
    }

    public function removeRole(int $id, int $roleId): void
    {
        $this->manage($id, function (User $user, Role $admin, int $activeAdmins) use ($roleId) {
            $role = Role::findOrFail($roleId);
            if ($role->is($admin) && $user->is_active && $user->hasRole($admin) && $activeAdmins <= 1) {
                throw ValidationException::withMessages(['role_id' => 'Il faut conserver un administrateur actif.']);
            }
            $user->removeRole($role);
        }, allowSelf: true);
    }

    private function manage(int $id, callable $operation, bool $allowSelf = false): void
    {
        DB::transaction(function () use ($id, $operation, $allowSelf) {
            // Serialize changes to admin access, including concurrent requests by two admins.
            $admin = Role::where('name', 'admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $admins = User::role($admin)->where('is_active', true)->lockForUpdate()->pluck('id');
            abort_unless($admins->contains(auth()->id()), 403);
            abort_if(!$allowSelf && $id === (int) auth()->id(), 403);
            $operation(User::lockForUpdate()->findOrFail($id), $admin, $admins->count());
        }, 3);
    }

    private function revoke(User $user): void
    {
        DB::table(config('auth.passwords.users.table'))->where('email', $user->email)->delete();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
        }
        if (config('broadcasting.dashboard_enabled')) {
            DB::afterCommit(function () use ($user) {
                try {
                    Broadcast::connection('reverb')->getPusher()->terminateUserConnections((string) $user->id);
                } catch (Throwable $error) {
                    report($error);
                    session()->now('realtime_warning', 'Impossible de confirmer la fermeture des connexions temps réel.');
                }
            });
        }
    }
}
