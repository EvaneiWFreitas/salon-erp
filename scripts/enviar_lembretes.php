<?php
/**
 * Envio automatico de lembretes de agendamento via WhatsApp.
 *
 * Uso (linha de comando):
 *   php scripts/enviar_lembretes.php
 *   php scripts/enviar_lembretes.php --dias=2
 *
 * Agende no Windows Task Scheduler, por exemplo diariamente as 18:00:
 *   C:\xampp\php\php.exe C:\xampp\htdocs\salon-erp\scripts\enviar_lembretes.php
 *
 * Observacoes:
 * - Envia apenas para agendamentos pendentes/confirmados daqui a N dias (padrao 1).
 * - Nao reenvia lembrete se ja existe notificacao do tipo lembrete para o agendamento.
 * - Requer a integracao do WhatsApp configurada no painel.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script deve ser executado via linha de comando.');
}

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Database;
use App\Services\WhatsAppService;

$dias = 1;
foreach ($argv as $arg) {
    if (preg_match('/^--dias=(\d+)$/', $arg, $m)) {
        $dias = max(0, (int) $m[1]);
    }
}

$dataAlvo = date('Y-m-d', strtotime('+' . $dias . ' day'));

echo '[' . date('Y-m-d H:i:s') . '] Buscando agendamentos para ' . $dataAlvo . PHP_EOL;

$agendamentos = Database::fetchAll(
    "SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
            s.nome AS servico_nome, s.duracao_minutos, p.nome AS profissional_nome
       FROM agendamentos a
       INNER JOIN clientes c ON c.id = a.cliente_id
       INNER JOIN servicos s ON s.id = a.servico_id
       INNER JOIN profissionais p ON p.id = a.profissional_id
      WHERE a.data = ?
        AND a.status IN ('pendente', 'confirmado')
        AND c.whatsapp IS NOT NULL AND c.whatsapp <> ''
        AND NOT EXISTS (
            SELECT 1 FROM notificacoes n
             WHERE n.agendamento_id = a.id
               AND n.tipo IN ('lembrete', 'status_lembrete')
        )
      ORDER BY a.hora_inicio",
    [$dataAlvo]
);

if ($agendamentos === []) {
    echo 'Nenhum lembrete a enviar.' . PHP_EOL;
    exit(0);
}

$enviados = 0;
$falhas = 0;

foreach ($agendamentos as $agendamento) {
    $resultado = WhatsAppService::notifyReminder($agendamento);
    $status = !empty($resultado['ok']) ? 'OK' : 'FALHA';
    if (!empty($resultado['ok'])) {
        $enviados++;
    } else {
        $falhas++;
    }
    echo sprintf(
        '%s  #%s %s %s as %s - %s%s',
        $status,
        $agendamento['codigo'],
        $agendamento['cliente_nome'],
        $agendamento['data'],
        substr((string) $agendamento['hora_inicio'], 0, 5),
        $resultado['message'] ?? '',
        PHP_EOL
    );
}

echo 'Concluido: ' . $enviados . ' lembrete(s) enviado(s), ' . $falhas . ' falha(s).' . PHP_EOL;
exit($falhas > 0 ? 1 : 0);
