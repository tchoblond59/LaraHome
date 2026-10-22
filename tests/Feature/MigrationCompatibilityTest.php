<?php

namespace Tests\Feature;

use App\Mqtt\MSMessage;
use App\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationCompatibilityTest extends TestCase
{
    public function testLoginFormAndProtectedPages()
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/spotify')->assertRedirect('/login');
        $this->get('/message')->assertRedirect('/login');
    }

    public function testMigrationsAndUserAuthentication()
    {
        $this->artisan('migrate', ['--force' => true]);
        foreach (['users', 'sensors', 'dashboards', 'widgets', 'scenarios', 'commands', 'spotify_configs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
        $user = User::create([
            'name' => 'Migration Test',
            'email' => 'migration@example.test',
            'password' => Hash::make('migration-test-password'),
        ]);
        $role = \Spatie\Permission\Models\Role::create(['name' => 'operator', 'guard_name' => 'web']);
        $permission = \Spatie\Permission\Models\Permission::create(['name' => 'view sensors', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user->assignRole($role);
        $this->assertTrue($user->fresh()->hasPermissionTo('view sensors'));
        $this->assertFalse($user->fresh()->hasRole('admin'));
        $this->post('/login', ['email' => $user->email, 'password' => 'migration-test-password'])
            ->assertStatus(302);
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertStatus(200);
        $this->assertArrayNotHasKey('password', $user->toArray());
    }

    public function testMySensorsMessageFormatWithoutSendingToBroker()
    {
        $this->artisan('migrate', ['--force' => true]);
        $message = new MSMessage(0);
        $message->set(12, 3, 'V_STATUS', 1);
        $message->setTopicPrefix('migration');
        $message->setMessage('1');
        $this->assertSame('topic://migration/12/3/1/1/2', $message->getTopic());
        $this->assertSame('1', $message->getMessage());
    }
}
