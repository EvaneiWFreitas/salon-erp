<?php
/**
 * Front controller - todas as requisicoes web passam por aqui.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Router;

// Cabecalhos de seguranca basicos
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

Router::dispatch();
