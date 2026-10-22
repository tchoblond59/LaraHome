<?php

use Illuminate\Support\Facades\Route;

    Route::group(['middleware' => ['web', 'auth']], function () {
        Route::get('/SSRollerShutter/config/{id}', [\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'config']);
        Route::get('/SSRollerShutter/calibrate/{id}', [\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'calibrate']);
        Route::post('/SSRollerShutter/open',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'open']);
        Route::post('/SSRollerShutter/close',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'close']);
        Route::post('/SSRollerShutter/stop',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'stop']);
        Route::post('/SSRollerShutter/percent/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'setPercent']);
        Route::get('/SSRollerShutter/endstop/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'endStop']);
        Route::post('/SSRollerShutter/addCommande/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'addCommande']);
});
