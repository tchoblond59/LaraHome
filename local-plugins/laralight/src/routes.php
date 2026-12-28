<?php

use Illuminate\Support\Facades\Route;
use Tchoblond59\LaraLight\Controllers\LaraLightController;
use Tchoblond59\LaraLight\LaraLightPlugin;

Route::get('/LaraLight/widget/{id}', [LaraLightController::class, 'show'])
    ->middleware(['web', 'auth'])->name('settings.'.LaraLightPlugin::TYPE);


    Route::group(['middleware' => ['web', 'auth', \App\Http\Middleware\AuthorizeDeviceSettings::class.':'.LaraLightPlugin::TYPE]], function () {
        Route::post('/LaraLight/action/setLevel',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'setLevel']);
        Route::post('/LaraLight/config/create',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'createConfig']);
        Route::post('/LaraLight/config/createPeriod',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'createPeriod']);
        Route::post('/LaraLight/config/assignPeriod',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'assignPeriod']);
        Route::post('/LaraLight/config/createCommand',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'createCommand']);
        Route::post('/LaraLight/widget/configuration/{id}',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'postConfiguration']);
        Route::post('/LaraLight/mode/update',[\Tchoblond59\LaraLight\Controllers\LaraLightController::class, 'updateMode']);
});

foreach (['period', 'periodConfig'] as $page) {
    Route::get('/LaraLight/widget/'.$page.'/{id}', [LaraLightController::class, 'show'])->middleware(['web', 'auth']);
}
