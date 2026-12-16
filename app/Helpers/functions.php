<?php
/**
 * Funcoes utilitarias globais do sistema.
 */
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    /**
     * Acessa configuracoes usando notacao de ponto: config('db.host').
     */
    function config(?string $key = null, mixed $default = null): mixed
    {
        static $config = null;
        if ($config === null) {
            $config = require BASE_PATH . '/config/config.php';
        }

        if ($key === null) {
            return $config;
        }

        $value = $config;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}

if (!function_exists('e')) {
    /**
     * Escapa saida para prevenir XSS.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = (string) config('app.url', '');
        if ($base === '') {
            $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
            $base = ($https ? 'https' : 'http') . '://' . $host . rtrim(dirname($script), '/');
        }
        $path = ltrim($path, '/');
        return rtrim($base, '/') . ($path !== '' ? '/' . $path : '');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $relative = 'assets/' . ltrim($path, '/');
        $url = url($relative);
        $file = BASE_PATH . '/public/' . $relative;
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }
        return $url;
    }
}

if (!function_exists('upload_url')) {
    function upload_url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return url('assets/uploads/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            header('Location: ' . $path);
        } else {
            header('Location: ' . url($path));
        }
        exit;
    }
}

if (!function_exists('back')) {
    function back(): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? url('admin');
        header('Location: ' . $referer);
        exit;
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('pull_flashes')) {
    function pull_flashes(): array
    {
        $flashes = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $flashes;
    }
}

if (!function_exists('set_old')) {
    function set_old(array $data): void
    {
        unset($data['senha'], $data['password'], $data['_token']);
        $_SESSION['_old'] = $data;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('money')) {
    function money(mixed $value): string
    {
        return 'R$ ' . number_format((float) $value, 2, ',', '.');
    }
}

if (!function_exists('number_br')) {
    function number_br(mixed $value, int $decimals = 2): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }
}

if (!function_exists('date_br')) {
    function date_br(?string $date): string
    {
        if (!$date) {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date('d/m/Y', $ts) : '';
    }
}

if (!function_exists('datetime_br')) {
    function datetime_br(?string $date): string
    {
        if (!$date) {
            return '';
        }
        $ts = strtotime($date);
        return $ts ? date('d/m/Y H:i', $ts) : '';
    }
}

if (!function_exists('hora_br')) {
    function hora_br(?string $time): string
    {
        return $time ? substr($time, 0, 5) : '';
    }
}

if (!function_exists('only_digits')) {
    function only_digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }
}

if (!function_exists('settings')) {
    function settings(): array
    {
        static $settings = null;
        if ($settings === null) {
            $settings = [];
            try {
                foreach (Database::fetchAll('SELECT chave, valor FROM configuracoes') as $row) {
                    $settings[$row['chave']] = $row['valor'];
                }
            } catch (\Throwable $e) {
                $settings = [];
            }
        }
        return $settings;
    }
}

if (!function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        $settings = settings();
        return $settings[$key] ?? $default;
    }
}

if (!function_exists('whatsapp_link')) {
    function whatsapp_link(?string $phone = null, string $message = ''): string
    {
        $phone = only_digits($phone ?: (string) setting('salon_whatsapp', ''));
        if ($phone !== '' && strlen($phone) <= 11) {
            $phone = '55' . $phone;
        }
        return 'https://wa.me/' . $phone . ($message !== '' ? '?text=' . rawurlencode($message) : '');
    }
}

if (!function_exists('agendamento_status_map')) {
    function agendamento_status_map(): array
    {
        return [
            'pendente' => ['label' => 'Pendente', 'cor' => 'warning'],
            'confirmado' => ['label' => 'Confirmado', 'cor' => 'success'],
            'concluido' => ['label' => 'Concluido', 'cor' => 'primary'],
            'cancelado' => ['label' => 'Cancelado', 'cor' => 'danger'],
            'faltou' => ['label' => 'Faltou', 'cor' => 'secondary'],
        ];
    }
}

if (!function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = agendamento_status_map();
        $item = $map[$status] ?? ['label' => ucfirst($status), 'cor' => 'secondary'];
        return '<span class="badge bg-' . $item['cor'] . '">' . e($item['label']) . '</span>';
    }
}

if (!function_exists('dia_semana_nome')) {
    function dia_semana_nome(int $dia): string
    {
        return ['Domingo', 'Segunda-feira', 'Terca-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sabado'][$dia] ?? '';
    }
}

if (!function_exists('upload_file')) {
    /**
     * Valida e move um arquivo enviado, retornando o caminho relativo salvo.
     */
    function upload_file(array $file, string $subdir, int $maxBytes = 5242880): ?string
    {
        if (!isset($file['tmp_name']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Falha no upload do arquivo (codigo ' . $file['error'] . ').');
        }
        if ((int) $file['size'] > $maxBytes) {
            throw new RuntimeException('O arquivo excede o limite de ' . round($maxBytes / 1048576, 1) . 'MB.');
        }

        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            throw new RuntimeException('Extensao de arquivo nao permitida.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $allowedMimes, true)) {
            throw new RuntimeException('O arquivo enviado nao e uma imagem valida.');
        }

        $dir = BASE_PATH . '/public/assets/uploads/' . trim($subdir, '/');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Nao foi possivel criar a pasta de upload.');
        }

        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Nao foi possivel salvar o arquivo.');
        }

        return trim($subdir, '/') . '/' . $name;
    }
}

if (!function_exists('delete_upload')) {
    function delete_upload(?string $relativePath): void
    {
        if (!$relativePath || str_contains($relativePath, '..')) {
            return;
        }
        $file = BASE_PATH . '/public/assets/uploads/' . ltrim($relativePath, '/');
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

if (!function_exists('is_json_request')) {
    function is_json_request(): bool
    {
        return App\Core\Request::wantsJson();
    }
}

if (!function_exists('mes_nome')) {
    function mes_nome(int $mes): string
    {
        return ['', 'Janeiro', 'Fevereiro', 'Marco', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'][$mes] ?? '';
    }
}
