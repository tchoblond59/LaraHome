<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function share(Request $request): array
    {
        return parent::share($request) + [
            'userName' => fn () => $request->user()?->name,
            'accountId' => fn () => $request->user()?->id,
            'admin' => fn () => $request->user()?->hasRole('admin') ?? false,
            'csrf' => fn () => csrf_token(),
            'preview' => config('plugins.preview'),
            'notice' => fn () => $request->session()->get('status'),
        ];
    }
}
