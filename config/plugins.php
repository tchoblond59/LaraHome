<?php

return [
    "preview" => env("LARAHOME_PREVIEW", false),

    // Native PluginInterface implementations, resolved by Laravel.
    'providers' => [],

    // The local type and package ID remain stable when a plugin is migrated.
    'legacy' => [
        'tchoblond59/sscompteur' => ['meter', \Tchoblond59\SSCompteur\Models\SSCompteur::class],
        'ugowarembourg/compteurcycle' => ['counter', \UgoWarembourg\Compteurcycle\Models\CompteurCycle::class],
    ],
];
