<?php

use Illuminate\Support\Facades\Route;
use Tchoblond59\SSCompteur\Controllers\MeterController;
use Tchoblond59\SSCompteur\SSCompteurPlugin;

Route::get('/widget/SSCompteur/{id}', MeterController::class)
    ->middleware(['web', 'auth'])->name('settings.'.SSCompteurPlugin::TYPE);
