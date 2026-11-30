<?php

// Maya Checkout settings. The keys come from .env (the shared sandbox keys are published by Maya).
return [
    'base_url' => env('MAYA_BASE_URL', 'https://pg-sandbox.paymaya.com'),
    'public_key' => env('MAYA_PUBLIC_KEY'),
    'secret_key' => env('MAYA_SECRET_KEY'),
    'timeout' => 15,
];