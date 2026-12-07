<?php

return [

    'otp' => [
        'enabled' => filter_var(env('OTP_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'driver' => env('OTP_DRIVER', 'log'),
        'ttl_seconds' => (int) env('OTP_TTL_SECONDS', 600),
        'length' => (int) env('OTP_LENGTH', 6),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'request_rate_limit' => (int) env('OTP_REQUEST_RATE_LIMIT', 5),
        'purpose_register' => 'register',
        'purpose_pin_reset' => 'pin_reset',
    ],

    'pin' => [
        'max_failed_attempts' => (int) env('PIN_MAX_FAILED_ATTEMPTS', 5),
        'lock_minutes' => (int) env('PIN_LOCK_MINUTES', 30),
        'min_length' => 4,
        'max_length' => 6,
    ],

    'age' => [
        'minimum' => 18,
    ],

    'currency' => 'ZMW',

    'checkout' => [
        'vat_rate' => (float) env('WINE_VAT_RATE', 0),
        'default_delivery_fee' => (float) env('WINE_DEFAULT_DELIVERY_FEE', 35),
    ],

];
