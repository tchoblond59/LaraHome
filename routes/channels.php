<?php

use App\Dashboard;
use App\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::connection('reverb')->channel('dashboard.{dashboard}', function (User $user, Dashboard $dashboard) {
    return $user->can('show', $dashboard);
});

Broadcast::connection('reverb')->channel('messages', fn (User $user) => true);
