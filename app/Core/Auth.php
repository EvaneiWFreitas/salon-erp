<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Autenticacao e controle de permissoes dos usuarios administrativos.
 */
class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;
    private static ?array $permissions = null;

    public static function attempt(string $email, string $password): bool|string
    {
        $email = strtolower(trim($email));
        $user = Database::fetch(
            'SELECT u.*, p.nome AS perfil_nome
               FROM usuarios u
               LEFT JOIN perfis p ON p.id = u.perfil_id
              WHERE u.email = ?',
            [$email]
        );

        if (!$user) {
            return 'E-mail ou senha incorretos.';
        }

        if ((int) $user['ativo'] !== 1) {
            return 'Este usuario esta inativo. Procure o administrador.';
        }

        if (!empty($user['bloqueado_ate']) && strtotime((string) $user['bloqueado_ate']) > time()) {
            return 'Conta temporariamente bloqueada por tentativas invalidas. Tente novamente mais tarde.';
        }

        if (!password_verify($password, (string) $user['senha'])) {
            self::registerFailure($user);
            return 'E-mail ou senha incorretos.';
        }

        // Login bem-sucedido: zera tentativas e atualiza ultimo acesso.
        Database::update('usuarios', [
            'tentativas_login' => 0,
            'bloqueado_ate' => null,
            'ultimo_acesso' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int) $user['id']]);

        $_SESSION['user_id'] = (int) $user['id'];
        Session::regenerate();
        self::$user = null;
        self::$loaded = false;
        self::$permissions = null;

        Audit::log('login', 'auth', 'Login realizado por ' . $user['email']);

        return true;
    }

    private static function registerFailure(array $user): void
    {
        $attempts = (int) $user['tentativas_login'] + 1;
        $data = ['tentativas_login' => $attempts];
        if ($attempts >= 5) {
            $data['bloqueado_ate'] = date('Y-m-d H:i:s', time() + 900);
            $data['tentativas_login'] = 0;
        }
        Database::update('usuarios', $data, 'id = :id', ['id' => (int) $user['id']]);
    }

    public static function check(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;

        if (!self::check()) {
            return self::$user = null;
        }

        self::$user = Database::fetch(
            'SELECT u.*, p.nome AS perfil_nome
               FROM usuarios u
               LEFT JOIN perfis p ON p.id = u.perfil_id
              WHERE u.id = ? AND u.ativo = 1',
            [(int) $_SESSION['user_id']]
        );

        if (!self::$user) {
            self::logoutSession();
        }

        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }

        $userId = self::id();
        if (!$userId) {
            return self::$permissions = [];
        }

        $rows = Database::fetchAll(
            'SELECT p.chave
               FROM permissoes p
               INNER JOIN perfil_permissoes pp ON pp.permissao_id = p.id
               INNER JOIN usuarios u ON u.perfil_id = pp.perfil_id
              WHERE u.id = ?',
            [$userId]
        );

        return self::$permissions = array_column($rows, 'chave');
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, self::permissions(), true);
    }

    public static function logout(): void
    {
        if ($userId = self::id()) {
            Audit::log('logout', 'auth', 'Logout do usuario #' . $userId);
        }
        self::logoutSession();
    }

    private static function logoutSession(): void
    {
        Session::forget('user_id');
        Session::regenerate();
        self::$user = null;
        self::$loaded = true;
        self::$permissions = null;
    }
}
