<?php

namespace Tests\Feature;

use App\Sensor;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $user;
    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->role = Role::create(['name' => 'admin']);
        $this->admin = User::factory()->create()->assignRole($this->role);
        $this->user = User::factory()->create(['password' => bcrypt('test-password'), 'api_token' => 'token']);
        DB::table('password_resets')->insert(['email' => $this->user->email, 'token' => 'reset']);
        $this->actingAs($this->admin);
    }

    private function payload(User $user): array
    {
        $rows = $this->get('/user')->assertOk()->viewData('page')['props']['users'];
        $row = collect($rows)->firstWhere('id', $user->id);
        return ['confirmation' => $user->email, 'counts' => [
            'dashboards' => $row['dashboards'], 'widgets' => $row['widgets'],
            'scenario_widgets' => $row['scenario_widgets'], 'alerts' => $row['alerts'] ?? 0,
        ]];
    }

    public function test_admin_protections(): void
    {
        $id = $this->admin->id;
        $role = $this->role->id;
        $payload = $this->payload($this->admin);
        $this->post("/user/status/$id", ['active' => false])->assertForbidden();
        $this->post("/user/delete/$id", $payload)->assertForbidden();
        $this->user->assignRole($this->role);
        $this->post("/user/status/{$this->user->id}", ['active' => false])->assertRedirect();
        $this->post("/user/deleteRole/$id", ['role_id' => $role])->assertSessionHasErrors('role_id');
        $this->post("/role/delete/$role")->assertForbidden();
        $this->post("/role/update/$role", ['name' => 'other'])->assertForbidden();
        $this->actingAs(User::factory()->create());
        $this->post("/user/delete/$id", $payload)->assertRedirect('/error/403');
        $this->post("/user/status/$id", ['active' => 0])->assertRedirect('/error/403');
        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }

    public function test_legacy_users_table_is_repaired_without_overwriting_existing_tokens(): void
    {
        $migration = require database_path('migrations/2026_12_29_181000_restore_missing_users_api_token.php');
        $migration->up();
        $this->assertSame('token', $this->user->fresh()->api_token);

        Schema::table('users', fn ($table) => $table->dropUnique(['api_token']));
        Schema::table('users', fn ($table) => $table->dropColumn('api_token'));
        $migration->up();

        $this->assertTrue(Schema::hasColumn('users', 'api_token'));
        $this->assertNull($this->user->fresh()->api_token);
        foreach ([false, true] as $active) {
            $this->post("/user/status/{$this->user->id}", ['active' => $active])->assertRedirect();
            $this->assertSame($active, $this->user->fresh()->is_active);
        }
    }

    public function test_suspend_and_restore_requires_new_login(): void
    {
        $id = $this->user->id;
        $credentials = ['email' => $this->user->email, 'password' => 'test-password'];
        $dashboard = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $id]);
        $this->post("/user/status/$id", ['active' => 0])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $id, 'is_active' => 0, 'remember_token' => null, 'api_token' => null]);
        $this->assertDatabaseCount('password_resets', 0);
        $this->assertFalse(Auth::validate($credentials));
        $this->assertNull(Auth::getProvider()->retrieveById($id));
        $this->post("/user/status/$id", ['active' => 1])->assertRedirect();
        $this->assertDatabaseHas('dashboards', ['id' => $dashboard]);
        Auth::forgetGuards();
        $this->withSession([Auth::guard()->getName() => $id])->get('/commands')->assertRedirect('/login');
        Auth::forgetGuards();
        $this->post('/login', $credentials)->assertSessionHas('account_version', 1);
        $this->get('/commands')->assertOk();
    }

    public function test_only_suspended_account_is_disconnected_after_commit(): void
    {
        config(['broadcasting.dashboard_enabled' => true]);
        $pusher = \Mockery::mock(\Pusher\Pusher::class);
        $pusher->shouldReceive('terminateUserConnections')->once()->with((string) $this->user->id)->andReturn((object) []);
        $broadcast = \Mockery::mock();
        $broadcast->shouldReceive('getPusher')->once()->andReturn($pusher);
        \Illuminate\Support\Facades\Broadcast::shouldReceive('connection')->once()->with('reverb')->andReturn($broadcast);
        $this->post("/user/status/{$this->user->id}", ['active' => false])->assertRedirect();
        $this->post("/user/status/{$this->user->id}", ['active' => true])->assertRedirect();
    }

    public function test_deletion_is_confirmed_atomic_and_scoped(): void
    {
        $id = $this->user->id;
        $this->user->assignRole($this->role)->givePermissionTo(Permission::create(['name' => 'read']));
        $sensor = Sensor::create(['name' => 'Room', 'node_address' => 1, 'sensor_address' => 2, 'device_type' => 'S_TEMP']);
        $scene = DB::table('scenarios')->insertGetId(['name' => 'Morning', 'enable' => true]);
        $config = DB::table('sstemp_configs')->insertGetId(['sensor_id' => $sensor->id]);
        foreach ([$this->user, $this->admin] as $owner) {
            $dashboard = DB::table('dashboards')->insertGetId(['name' => 'Home', 'user_id' => $owner->id]);
            DB::table('widgets')->insert(['dashboard_id' => $dashboard, 'sensor_id' => $sensor->id, 'name' => 'Room']);
            DB::table('scenario_widgets')->insert(['dashboard_id' => $dashboard, 'scenario_id' => $scene]);
            DB::table('sstemp_emails')->insert(['email' => $owner->email, 'sstemp_config_id' => $config]);
        }
        $payload = $this->payload($this->user);
        $this->assertEquals([1, 1, 1, 1], array_values($payload['counts']));
        $this->post("/user/delete/$id", ['confirmation' => 'wrong'] + $payload)->assertSessionHasErrors('confirmation');
        DB::table('dashboards')->insert(['name' => 'New', 'user_id' => $id]);
        $this->post("/user/delete/$id", $payload)->assertSessionHasErrors('confirmation');
        $this->assertDatabaseCount('widgets', 2);
        $this->assertDatabaseCount('password_resets', 1);
        $this->post("/user/delete/$id", $this->payload($this->user))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $id]);
        foreach (['model_has_roles', 'model_has_permissions'] as $table) {
            $this->assertDatabaseMissing($table, ['model_id' => $id]);
        }
        foreach (['dashboards', 'widgets', 'scenario_widgets', 'sstemp_emails', 'sstemp_configs', 'scenarios', 'sensors'] as $table) {
            $this->assertDatabaseCount($table, 1);
        }
        $this->assertDatabaseHas('dashboards', ['user_id' => $this->admin->id]);
        $this->assertDatabaseHas('sstemp_emails', ['email' => $this->admin->email]);
        $this->assertDatabaseCount('password_resets', 0);
    }
}
