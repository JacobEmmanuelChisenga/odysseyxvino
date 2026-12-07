<?php

return [

    'base_url' => rtrim((string) env('LENCO_BASE_URL', 'https://sandbox.lenco.co/access/v2'), '/'),

    'secret_key' => env('LENCO_SECRET_KEY'),

    'public_key' => env('LENCO_PUBLIC_KEY'),

    'country' => env('LENCO_COUNTRY', 'zm'),

    'fee_bearer' => env('LENCO_FEE_BEARER', 'merchant'),

    'currency' => env('LENCO_CURRENCY', 'ZMW'),

    /**
     * When true, no HTTP calls to Lenco; mobile may use mock-resolve in tests only.
     */
    'mock_mode' => (bool) env('LENCO_MOCK_MODE', false),

    /**
     * Guzzle TLS verification. Set false only for local Windows dev if cURL error 60.
     */
    'verify_ssl' => filter_var(env('LENCO_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),

];