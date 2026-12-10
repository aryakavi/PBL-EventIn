
<?php
require_once __DIR__ . '/env.php';

$midtrans = [
    'server_key' => $_ENV['MIDTRANS_SERVER_KEY'] ?? '',
    'is_production' => filter_var(
        $_ENV['MIDTRANS_IS_PRODUCTION'] ?? false,
        FILTER_VALIDATE_BOOLEAN
    ),
];

$midtrans['base_url'] = $midtrans['is_production']
    ? 'https://api.midtrans.com'
    : 'https://api.sandbox.midtrans.com';
