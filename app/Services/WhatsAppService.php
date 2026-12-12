<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Integracao real com a WhatsApp Business Cloud API (Meta).
 * Todas as tentativas sao registradas na tabela notificacoes.
 */
class WhatsAppService
{
    public static function isConfigured(): bool
    {
        return setting('whatsapp_ativo', '0') === '1'
            && trim((string) setting('whatsapp_token', '')) !== ''
            && trim((string) setting('whatsapp_phone_id', '')) !== '';
    }

    /**
     * Envia uma mensagem de texto para um numero.
     * Retorna ['ok' => bool, 'message' => string].
     */
    public static function send(string $to, string $message, string $tipo = 'geral', ?int $agendamentoId = null): array
    {
        $to = self::normalizePhone($to);

        if ($to === '') {
            self::log($agendamentoId, $tipo, '', $message, 'erro', 'Numero de destino invalido.', 0);
            return ['ok' => false, 'message' => 'Numero de WhatsApp invalido.'];
        }

        if (!self::isConfigured()) {
            self::log($agendamentoId, $tipo, $to, $message, 'nao_configurado', 'A integracao com o WhatsApp nao esta ativa ou configurada.', 0);
            return ['ok' => false, 'message' => 'WhatsApp nao configurado.'];
        }

        $version = trim((string) setting('whatsapp_api_version', 'v21.0'));
        $phoneId = trim((string) setting('whatsapp_phone_id', ''));
        $token = trim((string) setting('whatsapp_token', ''));
        $url = 'https://graph.facebook.com/' . $version . '/' . rawurlencode($phoneId) . '/messages';

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $message],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlError !== '') {
            self::log($agendamentoId, $tipo, $to, $message, 'erro', 'Falha de conexao: ' . $curlError, 1);
            return ['ok' => false, 'message' => 'Falha de conexao com a API do WhatsApp: ' . $curlError];
        }

        $decoded = json_decode((string) $response, true);
        $ok = $httpCode >= 200 && $httpCode < 300 && !isset($decoded['error']);

        if ($ok) {
            $wamid = $decoded['messages'][0]['id'] ?? '';
            self::log($agendamentoId, $tipo, $to, $message, 'enviado', 'HTTP ' . $httpCode . ' - ID: ' . $wamid, 1);
            return ['ok' => true, 'message' => 'Mensagem enviada com sucesso.'];
        }

        $errorMessage = $decoded['error']['message'] ?? substr((string) $response, 0, 500);
        self::log($agendamentoId, $tipo, $to, $message, 'erro', 'HTTP ' . $httpCode . ' - ' . $errorMessage, 1);
        return ['ok' => false, 'message' => 'A API recusou o envio: ' . $errorMessage];
    }

    /**
     * Normaliza o numero para o formato E.164 (somente digitos, com 55 para Brasil).
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }
        $digits = ltrim($digits, '0');
        if (strlen($digits) <= 11) {
            $digits = '55' . $digits;
        }
        if (strlen($digits) < 12 || strlen($digits) > 15) {
            return '';
        }
        return $digits;
    }

    private static function log(?int $agendamentoId, string $tipo, string $to, string $message, string $status, string $response, int $attempts): void
    {
        try {
            Database::insert('notificacoes', [
                'agendamento_id' => $agendamentoId,
                'tipo' => $tipo,
                'destinatario' => $to,
                'mensagem' => mb_substr($message, 0, 4000),
                'status' => $status,
                'resposta' => mb_substr($response, 0, 4000),
                'tentativas' => $attempts,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Falha ao registrar notificacao: ' . $e->getMessage());
        }
    }

    /**
     * Substitui placeholders de um template pelos dados do agendamento.
     */
    public static function renderTemplate(string $template, array $agendamento): string
    {
        $data = date_br($agendamento['data'] ?? null);
        $hora = hora_br($agendamento['hora_inicio'] ?? null);
        $replacements = [
            '{cliente}' => $agendamento['cliente_nome'] ?? '',
            '{telefone}' => $agendamento['cliente_telefone'] ?? '',
            '{whatsapp}' => $agendamento['cliente_whatsapp'] ?? '',
            '{servico}' => $agendamento['servico_nome'] ?? '',
            '{profissional}' => $agendamento['profissional_nome'] ?? '',
            '{data}' => $data,
            '{hora}' => $hora,
            '{codigo}' => $agendamento['codigo'] ?? '',
            '{salao}' => (string) setting('salon_nome', 'Salao'),
            '{endereco}' => (string) setting('salon_endereco', ''),
            '{valor}' => money($agendamento['valor'] ?? 0),
        ];
        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }

    /**
     * Notifica o salao sobre um novo agendamento e (opcionalmente) o cliente.
     */
    public static function notifyNewAppointment(array $agendamento): void
    {
        $salaoNumero = (string) setting('whatsapp_numero_salao', '');
        if ($salaoNumero !== '') {
            $template = (string) setting('whatsapp_msg_novo', "Novo agendamento #{codigo}\nCliente: {cliente}\nTelefone: {telefone}\nServico: {servico}\nProfissional: {profissional}\nData: {data} as {hora}");
            self::send($salaoNumero, self::renderTemplate($template, $agendamento), 'novo_agendamento', (int) ($agendamento['id'] ?? 0));
        }

        if (setting('whatsapp_notificar_cliente', '1') === '1' && !empty($agendamento['cliente_whatsapp'])) {
            $template = (string) setting('whatsapp_msg_cliente', "Ola {cliente}! Seu agendamento #{codigo} foi recebido.\nServico: {servico}\nProfissional: {profissional}\nData: {data} as {hora}\nAte breve!");
            self::send((string) $agendamento['cliente_whatsapp'], self::renderTemplate($template, $agendamento), 'cliente_novo', (int) ($agendamento['id'] ?? 0));
        }
    }

    /**
     * Notifica mudanca de status (confirmado, cancelado, alterado).
     */
    public static function notifyStatus(array $agendamento, string $status, ?string $observacao = null): void
    {
        $templates = [
            'confirmado' => setting('whatsapp_msg_confirmado', "Ola {cliente}! Seu agendamento #{codigo} esta CONFIRMADO para {data} as {hora} com {profissional}."),
            'cancelado' => setting('whatsapp_msg_cancelado', "Ola {cliente}, seu agendamento #{codigo} de {data} as {hora} foi cancelado. Qualquer duvida fale conosco."),
            'alterado' => setting('whatsapp_msg_alterado', "Ola {cliente}! Seu agendamento #{codigo} foi alterado para {data} as {hora}."),
            'lembrete' => setting('whatsapp_msg_lembrete', "Lembrete: {cliente}, voce tem {servico} marcado para {data} as {hora} com {profissional}. Codigo #{codigo}."),
        ];

        $template = (string) ($templates[$status] ?? '');
        if ($template === '' || empty($agendamento['cliente_whatsapp'])) {
            return;
        }

        $message = self::renderTemplate($template, $agendamento);
        if ($observacao) {
            $message .= "\nObs: " . $observacao;
        }
        self::send((string) $agendamento['cliente_whatsapp'], $message, 'status_' . $status, (int) ($agendamento['id'] ?? 0));
    }

    /**
     * Envia lembrete manual para um agendamento.
     */
    public static function notifyReminder(array $agendamento): array
    {
        if (empty($agendamento['cliente_whatsapp'])) {
            return ['ok' => false, 'message' => 'Cliente sem WhatsApp cadastrado.'];
        }
        $template = (string) setting('whatsapp_msg_lembrete', "Lembrete: {cliente}, voce tem {servico} marcado para {data} as {hora} com {profissional}. Codigo #{codigo}.");
        return self::send((string) $agendamento['cliente_whatsapp'], self::renderTemplate($template, $agendamento), 'lembrete', (int) $agendamento['id']);
    }
}
