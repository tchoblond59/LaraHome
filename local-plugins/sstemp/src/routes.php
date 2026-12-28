<?php

use App\Http\Middleware\AuthorizeDeviceSettings;
use Illuminate\Support\Facades\Route;
use Tchoblond59\SSTemp\Controllers\SSTempController;
use Tchoblond59\SSTemp\SSTempPlugin;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/widget/SSTemp/{id}', [SSTempController::class, 'legacy']);
    Route::get('/widgets/temperature/{id}', [SSTempController::class, 'show'])->name('settings.'.SSTempPlugin::TYPE);
    Route::middleware(AuthorizeDeviceSettings::class)->group(function () {
        Route::post('/update/sstemp/{id}', [SSTempController::class, 'update']);
        Route::post('/delete/sstemp/mail/{id}', [SSTempController::class, 'delete']);
    });
});
