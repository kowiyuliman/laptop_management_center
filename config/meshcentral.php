<?php

return [
    /*
    |--------------------------------------------------------------------------
    | MeshCentral Integration Driver
    |--------------------------------------------------------------------------
    | Supported drivers: "mock" (for local testing & dev), "meshctrl" (production)
    */
    'driver' => env('MESHCENTRAL_DRIVER', 'mock'),

    'url' => env('MESHCENTRAL_URL', 'https://127.0.0.1:443'),
    'fallback_url' => env('MESHCENTRAL_FALLBACK_URL', 'https://192.168.200.3'),
    'user' => env('MESHCENTRAL_USER', 'admin'),
    'password' => env('MESHCENTRAL_PASSWORD', ''),
    'ignore_tls' => env('MESHCENTRAL_IGNORE_TLS', true),
    'meshctrl_path' => env('MESHCENTRAL_CLI_PATH', 'meshctrl'),
    'timeout' => env('MESHCENTRAL_TIMEOUT', 60),
    'node_path' => env('MESHCENTRAL_NODE_PATH', 'C:\\Program Files\\nodejs\\node.exe'),

    /*
    |--------------------------------------------------------------------------
    | Pre-approved Scripts Directory & Default Account Config
    |--------------------------------------------------------------------------
    */
    'scripts_path' => resource_path('scripts/windows'),
    'default_user_password' => env('DEFAULT_LAPTOP_USER_PASSWORD', 'mptb1234'),
];

