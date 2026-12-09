<?php

// Maya Checkout settings. The keys come from .env (the shared sandbox keys are published by Maya).
return [
    'base_url' => env('MAYA_BASE_URL', 'https://pg-sandbox.paymaya.com'),
    'public_key' => env('MAYA_PUBLIC_KEY'),
    'secret_key' => env('MAYA_SECRET_KEY'),
    'timeout' => 15,
    // Send the Furrhouse logo and name to Maya before every checkout (set MAYA_BRANDING=false to switch off).
    'branding' => (bool) env('MAYA_BRANDING', true),
];