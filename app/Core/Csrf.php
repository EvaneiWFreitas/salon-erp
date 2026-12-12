<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Protecao CSRF baseada em token de sessao.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $token = null): bool
    {
        $token ??= Request::input('_token', Request::header('X-CSRF-Token'));
        return is_string($token)
            && !empty($_SESSION['_csrf_token'])
            && hash_equals((string) $_SESSION['_csrf_token'], $token);
    }

    public static function verifyOrFail(): void
    {
        if (Request::isPost()) {
            $token = Request::input('_token', Request::header('X-CSRF-Token'));
            if (!self::verify(is_string($token) ? $token : null)) {
                // 400 em vez de 419: alguns servidores Apache mapeiam 419 para 500.
                http_response_code(400);
                if (Request::wantsJson()) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => false, 'message' => 'Sessao expirada. Atualize a pagina e tente novamente.']);
                } else {
                    View::render('errors/419', ['titulo' => 'Sessao expirada', 'codigo' => 419], 'error');
                }
                exit;
            }
        }
    }
}
