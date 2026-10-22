<?php

use Illuminate\Support\Facades\Route;

    Route::group(['middleware' => ['web', 'auth']], function () {
        Route::post('/SSRelay/action/create/{id}',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'store']);
        Route::post('/SSRelay/action/toggle',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'toggle']);
        Route::get('/SSRelay/update/{id}',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'update'])->middleware('role:tech,update sensor');
        Route::post('/SSRelay/update/{id}',[\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'upgrade']);

        Route::get('/widget/SSRelay/{id}', [\Tchoblond59\SSRelay\Controllers\SSRelayController::class, 'configureWidget']);
});
