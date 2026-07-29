<?php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'my-status', 'public-products'],
    'allowed_methods' => ['GET'],
    'allowed_origins' => ['https://drakkon-hosting.com'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
