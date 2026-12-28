<?php

use Illuminate\Support\Facades\Route;

    Route::group(['middleware' => ['web', 'auth', \App\Http\Middleware\AuthorizeDeviceSettings::class]], function () {
        Route::post('/SSRelay/action/create/{id}',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'store']);
        Route::post('/SSRelay/action/toggle',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'toggle']);
        Route::post('/SSRelay/update/{id}',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'upgrade'])->middleware('role:tech,update sensor');

});
