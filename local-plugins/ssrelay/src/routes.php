<?php

use App\Http\Middleware\AuthorizeDeviceSettings;
use Illuminate\Support\Facades\Route;
use Tchoblond59\SSRelay\Controllers\SSRelayController;
use Tchoblond59\SSRelay\SSRelayPlugin;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/widget/SSRelay/{id}', [SSRelayController::class, 'show'])->name('settings.'.SSRelayPlugin::TYPE);
    Route::get('/SSRelay/update/{id}', [SSRelayController::class, 'show'])->middleware('role:tech,update sensor');
    Route::middleware(AuthorizeDeviceSettings::class)->group(function () {
        Route::post('/SSRelay/action/create/{id}', [SSRelayController::class, 'store']);
        Route::post('/SSRelay/action/toggle', [SSRelayController::class, 'toggle']);
        Route::post('/SSRelay/update/{id}', [SSRelayController::class, 'upgrade'])->middleware('role:tech,update sensor');
    });
});
