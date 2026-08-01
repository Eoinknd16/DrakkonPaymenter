<?php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'my-status', 'public-products', 'cart-data', 'cart-data/*', 'quick-add', 'payment-intent/*', 'checkout-data', 'invoice-data/*', 'security-data', 'security-data/*', 'notification-data', 'notification-data/*', 'payment-method-data', 'payment-method-data/*', 'backup-data', 'backup-data/*', 'panel-account-data', 'power-data/*'],
    'allowed_methods' => ['GET', 'POST', 'OPTIONS'],
    'allowed_origins' => ['https://drakkon-hosting.com'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
