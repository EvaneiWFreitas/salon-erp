<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Integracao com SMTP para envios de email do sistema.
 * Todas as mensagens sao registradas na tabela de logs.
 */
class EmailService
{
    public static function send(string $to, string $subject, string $message, string $tipo = 'geral', ?int $agendamentoId = null): array
    {
        $to = trim($to);
        if ($to === '') {
            self::log($agendamentoId, $tipo, '', $message, 'erro', 'Endereco de email invalido.', 0);
            return ['ok' => false, 'message' => 'Endereco de email invalido.'];
        }

        $smtpHost = (string) setting('smtp_host', 'smtp.gmail.com');
        $smtpPort = (int) setting('smtp_port', 587);
        $smtpUser = (string) setting('smtp_user', '');
        $smtpPass = (string) setting('smtp_pass', '');
        $smtpFrom = (string) setting('smtp_from', 'no-reply@sistema.com');

        if (!extension_loaded('openssl')) {
            self::log($agendamentoId, $tipo, $to, $subject, 'erro', 'Extensao OpenSSL nao carregada.', 0);
            return ['ok' => false, 'message' => 'Erro de configuracao: extensao OpenSSL nao disponivel.'];
        }

        if ($smtpUser === '' || $smtpPass === '') {
            self::log($agendamentoId, $tipo, $to, $subject, 'nao_configurado', 'Integracao de email nao configurada (smtp_user/smtp_pass).', 0);
            return ['ok' => false, 'message' => 'Integracao de email nao configurada.'];
        }

        $headers = "From: " . $smtpFrom . "\r\n";
        $headers .= "Reply-To: " . $smtpFrom . "\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "X-Mailer: Salon ERP\r\n";

        $mailBody = "[$tipo] " . $subject . "\n\n" . $message;

        try {
            $subjectEncoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $recipient = $to;

            $ok = @mail($recipient, $subjectEncoded, $mailBody, $headers);

            if ($ok) {
                self::log($agendamentoId, $tipo, $to, $subject, 'enviado', 'Email enviado via mail() function', 1);
                return ['ok' => true, 'message' => 'Email enviado com sucesso.'];
            } else {
                self::log($agendamentoId, $tipo, $to, $subject, 'erro', 'Falha ao enviar email via mail() function', 1);
                return ['ok' => false, 'message' => 'Falha ao enviar email.'];
            }
        } catch (\Throwable $e) {
            self::log($agendamentoId, $tipo, $to, $subject, 'erro', 'Excecao: ' . $e->getMessage(), 1);
            return ['ok' => false, 'message' => 'Erro ao enviar email: ' . $e->getMessage()];
        }
    }

    private static function log(?int $agendamentoId, string $tipo, string $to, string $subject, string $status, string $response, int $attempts): void
    {
        try {
            Database::insert('notificacoes', [
                'agendamento_id' => $agendamentoId,
                'tipo' => $tipo,
                'destinatario' => $to,
                'mensagem' => mb_substr($subject, 0, 4000),
                'status' => $status,
                'resposta' => mb_substr($response, 0, 4000),
                'tentativas' => $attempts,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Falha ao registrar notificacao de email: ' . $e->getMessage());
        }
    }
}