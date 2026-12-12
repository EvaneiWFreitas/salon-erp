<?php
/**
 * Configuracoes gerais da aplicacao.
 * Os valores sensiveis ficam no arquivo .env (nao versionado).
 */
return [
    'app' => [
        'name'     => env('APP_NAME', 'Salon ERP'),
        'env'      => env('APP_ENV', 'production'),
        'debug'    => (bool) env('APP_DEBUG', false),
        'url'      => rtrim((string) env('APP_URL', ''), '/'),
        'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),
    ],
    'db' => [
        'host'     => env('DB_HOST', '127.0.0.1'),
        'port'     => env('DB_PORT', '3306'),
        'database' => env('DB_DATABASE', 'salon_erp'),
        'username' => env('DB_USERNAME', 'root'),
        'password' => env('DB_PASSWORD', ''),
        'charset'  => 'utf8mb4',
    ],
    'paths' => [
        'storage'  => BASE_PATH . '/storage',
        'uploads'  => BASE_PATH . '/public/assets/uploads',
    ],
];
