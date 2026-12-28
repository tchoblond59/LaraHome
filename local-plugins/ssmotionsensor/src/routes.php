<?php

use Illuminate\Support\Facades\Route;
use Tchoblond59\SSMotionSensor\Controllers\MotionController;
use Tchoblond59\SSMotionSensor\SSMotionSensorPlugin;

Route::get('/widget/ssmotion/infos/{id}', MotionController::class)
    ->middleware(['web', 'auth'])->name('settings.'.SSMotionSensorPlugin::TYPE);
