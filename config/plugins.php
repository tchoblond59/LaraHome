<?php

return [
    "preview" => env("LARAHOME_PREVIEW", false),

    // Native PluginInterface implementations, resolved by Laravel.
    'providers' => [],

    // The local type and package ID remain stable when a plugin is migrated.
    'legacy' => [
        'tchoblond59/laralight' => ['light', \Tchoblond59\LaraLight\Models\LaraLight::class],
        'tchoblond59/sscompteur' => ['meter', \Tchoblond59\SSCompteur\Models\SSCompteur::class],
        'tchoblond59/ssmotionsensor' => ['motion', \Tchoblond59\SSMotionSensor\Models\SSMotionSensor::class],
        'tchoblond59/ssrelay' => ['relay', \Tchoblond59\SSRelay\Models\SSRelay::class],
        'tchoblond59/ssrollershutter' => ['shutter', \Tchoblond59\SSRollerShutter\Models\SSRollerShutter::class],
        'tchoblond59/sstemp' => ['temperature', \Tchoblond59\SSTemp\Models\SSTemp::class],
        'ugowarembourg/compteurcycle' => ['counter', \UgoWarembourg\Compteurcycle\Models\CompteurCycle::class],
    ],
];
