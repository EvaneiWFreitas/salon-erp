<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Roteador simples com suporte a parametros e middlewares.
 */
class Router
{
    private static array $routes = [];

    public static function get(string $path, string $action, array $middleware = []): void
    {
        self::add('GET', $path, $action, $middleware);
    }

    public static function post(string $path, string $action, array $middleware = []): void
    {
        self::add('POST', $path, $action, $middleware);
    }

    private static function add(string $method, string $path, string $action, array $middleware = []): void
    {
        self::$routes[] = [
            'method' => $method,
            'path' => '/' . trim($path, '/'),
            'action' => $action,
            'middleware' => $middleware,
        ];
    }

    public static function dispatch(): void
    {
        try {
            // Toda requisicao POST exige token CSRF valido.
            Csrf::verifyOrFail();

            $method = Request::method();
            $uri = self::currentPath();

            foreach (self::$routes as $route) {
                if ($route['method'] !== $method) {
                    continue;
                }

                $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $route['path']) . '$#';
                if (!preg_match($pattern, $uri, $matches)) {
                    continue;
                }

                self::runMiddlewares($route['middleware']);

                $params = [];
                foreach ($matches as $key => $value) {
                    if (!is_int($key)) {
                        $params[] = urldecode($value);
                    }
                }

                [$controllerName, $methodName] = explode('@', $route['action']);
                $class = 'App\\Controllers\\' . $controllerName;
                if (!class_exists($class)) {
                    self::abort(500, 'Controller nao encontrado: ' . $controllerName);
                }

                $controller = new $class();
                if (!method_exists($controller, $methodName)) {
                    self::abort(500, 'Metodo nao encontrado: ' . $methodName);
                }

                $controller->{$methodName}(...$params);
                return;
            }

            self::abort(404);
        } catch (Throwable $e) {
            self::handleException($e);
        }
    }

    private static function currentPath(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = self::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');
        return $uri === '/' ? '/' : rtrim($uri, '/');
    }

    private static function basePath(): string
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $dir = rtrim(str_replace('/index.php', '', $script), '/');
        return $dir === '/' ? '' : $dir;
    }

    private static function runMiddlewares(array $middlewares): void
    {
        foreach ($middlewares as $middleware) {
            if ($middleware === 'auth') {
                if (!Auth::check()) {
                    if (Request::wantsJson()) {
                        http_response_code(401);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['ok' => false, 'message' => 'Nao autenticado.', 'redirect' => url('admin/login')]);
                        exit;
                    }
                    flash('warning', 'Faca login para acessar o painel.');
                    redirect('admin/login');
                }
            }

            if ($middleware === 'guest' && Auth::check()) {
                redirect('admin');
            }

            if (str_starts_with($middleware, 'permission:')) {
                $permission = substr($middleware, strlen('permission:'));
                if (!Auth::can($permission)) {
                    if (Request::wantsJson()) {
                        http_response_code(403);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['ok' => false, 'message' => 'Voce nao tem permissao para esta acao.']);
                        exit;
                    }
                    self::abort(403);
                }
            }
        }
    }

    public static function abort(int $code, string $message = ''): never
    {
        http_response_code($code);
        if (Request::wantsJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => $message ?: 'Erro ' . $code]);
            exit;
        }
        View::render('errors/' . $code, ['titulo' => 'Erro ' . $code, 'mensagem' => $message], 'error');
        exit;
    }

    private static function handleException(Throwable $e): void
    {
        $logDir = BASE_PATH . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        @file_put_contents(
            $logDir . '/app-' . date('Y-m-d') . '.log',
            '[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine() . PHP_EOL . $e->getTraceAsString() . PHP_EOL,
            FILE_APPEND
        );

        http_response_code(500);
        if (config('app.debug')) {
            echo '<h1>Erro interno</h1><p>' . e($e->getMessage()) . '</p><pre>' . e($e->getTraceAsString()) . '</pre>';
            echo '<p>Arquivo: ' . e($e->getFile()) . ':' . $e->getLine() . '</p>';
            return;
        }

        View::render('errors/500', ['titulo' => 'Erro interno', 'mensagem' => 'Ocorreu um erro inesperado. Tente novamente.'], 'error');
    }
}
