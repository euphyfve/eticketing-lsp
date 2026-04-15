<?php
declare(strict_types=1);

$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);

    if ($value === false) {
        return $default;
    }

    $value = trim((string) $value);

    return $value === '' ? $default : $value;
};

$gatewayCredentials = [
    'username' => $env('DB_GATEWAY_USER', 'db_gateway_eticket'),
    'password' => $env('DB_GATEWAY_PASS', 'change_me_gateway_password'),
];

$adminCredentials = [
    'username' => $env('DB_ADMIN_USER', 'db_admin_eticket'),
    'password' => $env('DB_ADMIN_PASS', 'change_me_admin_password'),
];

$customerCredentials = [
    'username' => $env('DB_CUSTOMER_USER', 'db_customer_eticket'),
    'password' => $env('DB_CUSTOMER_PASS', 'change_me_customer_password'),
];

return [
    'app' => [
        'name' => $env('APP_NAME', 'AeroTicket Privilege'),
        'base_path' => rtrim($env('APP_BASE_PATH', ''), '/'),
        'timezone' => $env('APP_TIMEZONE', 'Asia/Jakarta'),
        'proof_upload_dir' => dirname(__DIR__) . '/public/uploads/proofs',
        'proof_public_path' => 'uploads/proofs',
        'max_upload_size' => 5 * 1024 * 1024,
    ],
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', '3306'),
        'database' => $env('DB_NAME', 'eticketing_pesawat'),
        'connections' => [
            'gateway' => $gatewayCredentials,
            'gateway_registration' => $gatewayCredentials,
            'admin' => $adminCredentials,
            'customer' => $customerCredentials,
        ],
    ],
];
