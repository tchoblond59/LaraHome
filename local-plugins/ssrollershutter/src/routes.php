<?php

use Illuminate\Support\Facades\Route;
use Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController;
use Tchoblond59\SSRollerShutter\SSRollerShutterPlugin;

Route::get('/SSRollerShutter/config/{id}', [SSRollerShutterController::class, 'show'])
    ->middleware(['web', 'auth'])->name('settings.'.SSRollerShutterPlugin::TYPE);


    Route::group(['middleware' => ['web', 'auth', \App\Http\Middleware\AuthorizeDeviceSettings::class.':'.SSRollerShutterPlugin::TYPE]], function () {
        Route::post('/SSRollerShutter/calibrate/{id}', [\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'calibrate']);
        Route::post('/SSRollerShutter/open',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'open']);
        Route::post('/SSRollerShutter/close',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'close']);
        Route::post('/SSRollerShutter/stop',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'stop']);
        Route::post('/SSRollerShutter/percent/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'setPercent']);
        Route::post('/SSRollerShutter/endstop/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'endStop']);
        Route::post('/SSRollerShutter/addCommande/{id}',[\Tchoblond59\SSRollerShutter\Controllers\SSRollerShutterController::class, 'addCommande']);
});
