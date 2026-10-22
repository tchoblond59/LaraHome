<?php

namespace Tests\Feature;

use App\SpotifyCommand;
use App\SpotifyConfig;
use Mockery;
use SpotifyWebAPI\Session;
use SpotifyWebAPI\SpotifyWebAPI;
use Tests\TestCase;

class SpotifyCompatibilityTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function testDeviceCanBeConfiguredBeforeOAuthTokensExist()
    {
        $config = new SpotifyConfig();
        $config->device_id = 'test-device';
        $config->save();
        $this->assertNull($config->fresh()->access_token);
        $this->assertNull($config->fresh()->refresh_token);
    }

    public function testPlaybackRefreshesAccessTokenWithoutLosingRefreshToken()
    {
        $config = new SpotifyConfig();
        $config->forceFill(['device_id' => 'test-device', 'access_token' => 'old-access', 'refresh_token' => 'existing-refresh']);
        $config->save();
        $session = Mockery::mock(Session::class);
        $session->shouldReceive('refreshAccessToken')->once()->with('existing-refresh')->andReturn(true);
        $session->shouldReceive('getAccessToken')->once()->andReturn('new-access');
        $session->shouldReceive('getRefreshToken')->once()->andReturn('');
        $api = Mockery::mock(SpotifyWebAPI::class);
        $api->shouldReceive('setAccessToken')->once()->with('new-access')->andReturnSelf();
        $api->shouldReceive('play')->once()->with('test-device', ['uris' => ['spotify:track:test']])->andReturn(true);
        $this->app->instance(Session::class, $session);
        $this->app->instance(SpotifyWebAPI::class, $api);
        $command = new SpotifyCommand();
        $command->type = 'track';
        $command->uri = 'spotify:track:test';
        $command->play();
        $this->assertSame('new-access', $config->fresh()->access_token);
        $this->assertSame('existing-refresh', $config->fresh()->refresh_token);
    }
}
