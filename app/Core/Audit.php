<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Registro de auditoria das acoes administrativas.
 */
class Audit
{
    public static function log(string $action, string $module, ?string $details = null): void
    {
        try {
            Database::insert('logs_sistema', [
                'usuario_id' => Auth::id(),
                'acao' => $action,
                'modulo' => $module,
                'detalhes' => $details,
                'ip' => Request::ip(),
                'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Falha de log nao deve interromper a operacao do sistema.
            error_log('Falha ao gravar log: ' . $e->getMessage());
        }
    }
}
