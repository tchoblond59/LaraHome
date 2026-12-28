<?php

namespace App\Http\Controllers;

use App\Command;
use App\SpotifyCommand;
use App\SpotifyConfig;
use Illuminate\Http\Request;
use SpotifyWebAPI\SpotifyWebAPI;
use Inertia\Inertia;
use SpotifyWebAPI\SpotifyWebAPIException;

class SpotifyController extends Controller
{
    public function index()
    {
        $session = app(\SpotifyWebAPI\Session::class);
        abort_if(config('plugins.preview'), 403);
        $state = \Illuminate\Support\Str::random(40);
        session()->put('spotify_state', $state);
        $options = [
            'state' => $state,
            'scope' => [
                'playlist-read-private',
                'user-read-currently-playing',
                'user-read-playback-state',
                'user-modify-playback-state',
                'user-read-recently-played',
            ],
        ];
        return redirect()->away($session->getAuthorizeUrl($options));
    }

    public function spotifyok(Request $request)
    {
        $session = app(\SpotifyWebAPI\Session::class);
        $state = $request->session()->pull('spotify_state');
        abort_unless(is_string($state) && hash_equals($state, (string) $request->state), 403);
        $session->requestAccessToken($request->code);
        $accessToken = $session->getAccessToken();
        $refreshToken = $session->getRefreshToken();
        $config = SpotifyConfig::first();
        if (!$config) {
            $config = new SpotifyConfig();
        }
        $config->access_token = $accessToken;
        $config->refresh_token = $refreshToken;
        $config->save();
        $request->session()->put('access_token', $accessToken);
        $request->session()->put('refresh_token', $refreshToken);
        return redirect()->route('spotify_config');
    }

    public function config(Request $request)
    {
        $config = SpotifyConfig::first();
        $props = [
            'device' => $config?->device_id, 'track' => $config?->track_id,
            'devices' => [], 'tracks' => [], 'playlists' => [], 'connected' => false,
        ];
        if (!config('plugins.preview') && $config?->access_token) {
            $api = app(SpotifyWebAPI::class);
            $api->setAccessToken($config->access_token);
            try {
                $props['devices'] = $api->getMyDevices()->devices;
                $props['tracks'] = collect($api->getMyRecentTracks()->items)->pluck('track')->filter()->values();
                $props['playlists'] = $api->getMyPlaylists()->items;
                $props['connected'] = true;
            } catch (SpotifyWebAPIException $error) {
                if ($error->getCode() != 401) {
                    report($error);
                }
            }
        }

        return Inertia::render('Spotify', $props);
    }

    public function updateDefaultDevice(Request $request)
    {
        $this->validate($request, [
            'spotify_device_id' => 'required',
        ]);
        $spotify_config = SpotifyConfig::first();
        if ($spotify_config) {
            $spotify_config->device_id = $request->spotify_device_id;
            $spotify_config->save();
        } else {
            $spotify_config = new SpotifyConfig();
            $spotify_config->device_id = $request->spotify_device_id;
            $spotify_config->save();
        }
        return request()->header('X-Inertia') ? back() : response()->json('ok');
    }

    public function updateDefaultTrack(Request $request)
    {
        $this->validate($request, [
            'spotify_track_id' => 'required',
        ]);
        $spotify_config = SpotifyConfig::first();
        if ($spotify_config) {
            $spotify_config->track_id = $request->spotify_track_id;
            $spotify_config->save();
        } else {
            $spotify_config = new SpotifyConfig();
            $spotify_config->track_id = $request->spotify_track_id;
            $spotify_config->save();
        }
        return request()->header('X-Inertia') ? back() : response()->json('ok');
    }

    public function searchTrack(Request $request)
    {
        $this->validate($request, [
            'search_track' => 'required',
        ]);
        $spotify_config = SpotifyConfig::first();
        abort_if(config('plugins.preview') || !$spotify_config?->access_token, 403);
        $api = app(SpotifyWebAPI::class);
        $api->setAccessToken($spotify_config->access_token);
        $search = $api->search($request->search_track, 'track');
        $tracks = $search->tracks->items;
        return response()->json(collect($tracks)->filter()->values());
    }

    public function searchPlaylist(Request $request)
    {
        $this->validate($request, [
            'search_playlist' => 'required',
        ]);
        $spotify_config = SpotifyConfig::first();
        abort_if(config('plugins.preview') || !$spotify_config?->access_token, 403);
        $api = app(SpotifyWebAPI::class);
        $api->setAccessToken($spotify_config->access_token);
        $search = $api->search($request->search_playlist, 'playlist');
        $playlist = $search->playlists;
        return response()->json(collect($playlist->items)->filter()->values());
    }

    public function createAction(Request $request)
    {
        //dd($request->toArray());
        $this->validate($request, [
            'type' => 'required',
            'uri' => 'required',
            'name' => 'required',
        ]);
        $spotify_command = new SpotifyCommand();
        $spotify_command->type = $request->type;
        $spotify_command->device_id = SpotifyConfig::first()->device_id;
        $spotify_command->uri = $request->uri;
        $spotify_command->save();
        $command = new Command();
        $command->name = ucfirst($request->type) . ' ' . $request->name;
        $spotify_command->command()->save($command);
        return redirect()->back();
    }
}
