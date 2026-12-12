<?php
/**
 * Bootstrap da aplicacao: carrega ambiente, autoload, helpers e rotas.
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__);

require_once BASE_PATH . '/app/Core/Env.php';
App\Core\Env::load(BASE_PATH . '/.env');

// Autoload PSR-4 simplificado (namespace App\ -> pasta app/)
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $relative = substr($class, strlen($prefix));
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

require_once BASE_PATH . '/app/Helpers/functions.php';

date_default_timezone_set((string) config('app.timezone', 'America/Sao_Paulo'));

// Sessao segura (cookie httpOnly + SameSite)
App\Core\Session::start();

// Registro das rotas
require_once BASE_PATH . '/routes/web.php';
