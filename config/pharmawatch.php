<?php

return [
    'demo_mode' => (bool) env('PHARMAWATCH_DEMO_MODE', true),

    'expiry_critical_days' => (int) env('PHARMAWATCH_EXPIRY_CRITICAL_DAYS', 180),
    'expiry_warning_days' => (int) env('PHARMAWATCH_EXPIRY_WARNING_DAYS', 365),
    'return_urgent_days' => (int) env('PHARMAWATCH_RETURN_URGENT_DAYS', 30),
    'price_spike_threshold_pct' => (float) env('PHARMAWATCH_PRICE_SPIKE_THRESHOLD_PCT', 10),

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout_seconds' => (int) env('GEMINI_TIMEOUT_SECONDS', 15),
    ],
];
