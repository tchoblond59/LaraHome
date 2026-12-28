<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InertiaHomeTest extends TestCase
{
    use RefreshDatabase;

    public function testOwnerCanCreateAndListOnlyTheirDashboards(): void
    {
        $owner = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'unused']);
        DB::table('dashboards')->insert(['name' => 'Private', 'user_id' => $other->id]);

        $version = app(\Inertia\Middleware::class)->version(request());
        $this->actingAs($owner)->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) $version]);
        $this->get('/')->assertOk()->assertJsonCount(0, 'props.dashboards');
        $this->post('/dashboard/create', ['name' => 'Kitchen'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Home')
            ->assertJsonCount(1, 'props.dashboards')
            ->assertJsonPath('props.dashboards.0.name', 'Kitchen')
            ->assertJsonPath('props.dashboards.0.widgets_count', 0)
            ->assertJsonPath('props.dashboards.0.scenario_widgets_count', 0);
    }
}
