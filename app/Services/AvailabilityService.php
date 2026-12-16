<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Calcula horarios disponiveis e previne conflitos de agenda.
 */
class AvailabilityService
{
    /**
     * Retorna os horarios disponiveis para um profissional/servico em uma data.
     */
    public static function slots(int $profissionalId, int $servicoId, string $data, ?int $ignorarAgendamentoId = null): array
    {
        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ? AND ativo = 1', [$servicoId]);
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ? AND ativo = 1', [$profissionalId]);

        if (!$servico || !$profissional) {
            return ['ok' => false, 'slots' => [], 'motivo' => 'Servico ou profissional indisponivel.'];
        }

        $timestamp = strtotime($data);
        if (!$timestamp) {
            return ['ok' => false, 'slots' => [], 'motivo' => 'Data invalida.'];
        }

        $hoje = strtotime(date('Y-m-d'));
        $maxDias = (int) setting('agendamento_antecedencia_maxima_dias', 60);
        if ($timestamp < $hoje) {
            return ['ok' => true, 'slots' => [], 'motivo' => 'Esta data ja passou.'];
        }
        if ($timestamp > strtotime('+' . $maxDias . ' days', $hoje)) {
            return ['ok' => true, 'slots' => [], 'motivo' => 'Agendamentos permitidos apenas para os proximos ' . $maxDias . ' dias.'];
        }

        $diaSemana = (int) date('w', $timestamp);
        $inicioDia = $data . ' 00:00:00';
        $fimDia = $data . ' 23:59:59';

        // Bloqueios do profissional ou do salao (folgas, ferias, feriados)
        $bloqueio = Database::fetch(
            'SELECT * FROM bloqueios_agenda
              WHERE (profissional_id = ? OR profissional_id IS NULL)
                AND data_inicio <= ? AND data_fim >= ?
              LIMIT 1',
            [$profissionalId, $fimDia, $inicioDia]
        );
        if ($bloqueio) {
            return ['ok' => true, 'slots' => [], 'motivo' => 'Agenda indisponivel: ' . ($bloqueio['motivo'] ?: ucfirst((string) $bloqueio['tipo']))];
        }

        $janela = self::janelaTrabalho($profissionalId, $diaSemana);
        if (!$janela) {
            return ['ok' => true, 'slots' => [], 'motivo' => 'Profissional nao atende neste dia.'];
        }

        [$abre, $fecha, $almocoInicio, $almocoFim] = $janela;
        $duracao = max(5, (int) $servico['duracao_minutos']);
        $passo = max(5, (int) setting('agendamento_intervalo', 30));

        // Agendamentos existentes no dia (exceto cancelados/faltas)
        $params = [$profissionalId, $data];
        $sql = "SELECT hora_inicio, hora_fim FROM agendamentos
                 WHERE profissional_id = ? AND data = ?
                   AND status IN ('pendente','confirmado','concluido')";
        if ($ignorarAgendamentoId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignorarAgendamentoId;
        }
        $existentes = Database::fetchAll($sql, $params);

        $agora = time();
        $minimoTimestamp = $agora + ((int) setting('agendamento_antecedencia_minima_horas', 2) * 3600);
        $slots = [];

        $inicioTs = strtotime($data . ' ' . $abre);
        $fimTs = strtotime($data . ' ' . $fecha);
        $passoMs = $passo * 60;

        for ($ts = $inicioTs; $ts + ($duracao * 60) <= $fimTs; $ts += $passoMs) {
            if ($ts < $minimoTimestamp) {
                continue;
            }

            $inicioSlot = date('H:i', $ts);
            $fimSlot = date('H:i', $ts + ($duracao * 60));
            $disponivel = true;

            // Intervalo de almoco/descanso
            if ($almocoInicio && $almocoFim && self::overlap($inicioSlot, $fimSlot, substr($almocoInicio, 0, 5), substr($almocoFim, 0, 5))) {
                $disponivel = false;
            }

            if ($disponivel) {
                foreach ($existentes as $existente) {
                    if (self::overlap($inicioSlot, $fimSlot, substr((string) $existente['hora_inicio'], 0, 5), substr((string) $existente['hora_fim'], 0, 5))) {
                        $disponivel = false;
                        break;
                    }
                }
            }

            $slots[] = ['hora' => $inicioSlot, 'fim' => $fimSlot, 'disponivel' => $disponivel];
        }

        $livres = count(array_filter($slots, static fn (array $slot): bool => $slot['disponivel']));

        return ['ok' => true, 'slots' => $slots, 'motivo' => $livres === 0 ? 'Nenhum horario livre nesta data.' : ''];
    }

    /**
     * Verifica conflito de horario para um profissional (usado dentro de transacao).
     */
    public static function hasConflict(int $profissionalId, string $data, string $inicio, string $fim, ?int $ignorarId = null): bool
    {
        $params = [$profissionalId, $data, $fim, $inicio];
        $sql = "SELECT COUNT(*) FROM agendamentos
                 WHERE profissional_id = ? AND data = ?
                   AND status IN ('pendente','confirmado','concluido')
                   AND hora_inicio < ? AND hora_fim > ?";
        if ($ignorarId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignorarId;
        }
        if ((int) Database::fetchColumn($sql, $params) > 0) {
            return true;
        }

        $bloqueio = Database::fetch(
            'SELECT COUNT(*) AS total FROM bloqueios_agenda
              WHERE (profissional_id = ? OR profissional_id IS NULL)
                AND data_inicio < ? AND data_fim > ?',
            [$profissionalId, $data . ' ' . $fim, $data . ' ' . $inicio]
        );
        return (int) ($bloqueio['total'] ?? 0) > 0;
    }

    /**
     * Retorna [abre, fecha, almoco_inicio, almoco_fim] para o dia da semana.
     */
    public static function janelaTrabalho(int $profissionalId, int $diaSemana): ?array
    {
        $disp = Database::fetch(
            'SELECT * FROM disponibilidade_profissionais
              WHERE profissional_id = ? AND dia_semana = ? AND ativo = 1',
            [$profissionalId, $diaSemana]
        );

        if ($disp) {
            return [(string) $disp['hora_inicio'], (string) $disp['hora_fim'], $disp['intervalo_inicio'] ? (string) $disp['intervalo_inicio'] : null, $disp['intervalo_fim'] ? (string) $disp['intervalo_fim'] : null];
        }

        $salao = Database::fetch(
            'SELECT * FROM horarios_funcionamento WHERE dia_semana = ? AND ativo = 1',
            [$diaSemana]
        );

        if (!$salao) {
            return null;
        }

        return [(string) $salao['abre'], (string) $salao['fecha'], null, null];
    }

    /**
     * Verifica se dois intervalos HH:MM se sobrepoem.
     */
    public static function overlap(string $inicioA, string $fimA, string $inicioB, string $fimB): bool
    {
        return $inicioA < $fimB && $fimA > $inicioB;
    }

    /**
     * Calcula hora final somando a duracao do servico.
     */
    public static function horaFim(string $horaInicio, int $duracaoMinutos, ?string $data = null): string
    {
        $base = $data ? strtotime($data . ' ' . $horaInicio) : strtotime('2000-01-01 ' . $horaInicio);
        return date('H:i:s', $base + ($duracaoMinutos * 60));
    }
}
