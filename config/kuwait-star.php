<?php

return [
    'base_url' => env('KUWAIT_STAR_BASE_URL', 'https://sandbox.eezee-pay.com'),
    'mode' => env('KUWAIT_STAR_MODE', 'sandbox'),
    'username' => env('KUWAIT_STAR_USERNAME'),
    'password' => env('KUWAIT_STAR_PASSWORD'),
    'orders_enabled' => env('KUWAIT_STAR_ORDERS_ENABLED', false),
    'live_confirmed' => env('KUWAIT_STAR_LIVE_CONFIRMED', false),
    // Treasury-approved effective USD/EGP rate, including transfer/FX buffer.
    // No default: foreign currency costs must fail closed without a rate.
    'usd_to_egp' => env('PROVIDER_USD_TO_EGP'),
];
