<?php

return [
    "preview" => env("LARAHOME_PREVIEW", false),

    // Native PluginInterface implementations, resolved by Laravel.
    'providers' => [],

    // Optional compatibility adapters for third-party installations.
    'legacy' => [],

    'meter_type' => (int) env('SSCOMPTEUR_TYPE', 18),
    'meter_price' => (float) env('SSCOMPTEUR_PRICE', 0.14490),
];
