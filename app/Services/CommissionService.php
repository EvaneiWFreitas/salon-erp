<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Calculo e registro de comissoes de servicos e produtos.
 */
class CommissionService
{
    public static function forAtendimento(int $atendimentoId): void
    {
        $atendimento = Database::fetch(
            'SELECT a.*, s.comissao_percentual AS servico_percentual, p.comissao_percentual AS profissional_percentual
               FROM atendimentos a
               LEFT JOIN agendamentos ag ON ag.id = a.agendamento_id
               LEFT JOIN servicos s ON s.id = ag.servico_id
               LEFT JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.id = ?',
            [$atendimentoId]
        );

        if (!$atendimento) {
            return;
        }

        $existente = Database::fetch('SELECT id FROM comissoes WHERE atendimento_id = ? LIMIT 1', [$atendimentoId]);
        if ($existente) {
            return;
        }

        $percentual = $atendimento['servico_percentual'] !== null
            ? (float) $atendimento['servico_percentual']
            : (float) ($atendimento['profissional_percentual'] ?? 0);
        $base = (float) $atendimento['valor_servicos'];
        $valor = round($base * $percentual / 100, 2);

        if ($valor <= 0) {
            return;
        }

        Database::insert('comissoes', [
            'profissional_id' => (int) $atendimento['profissional_id'],
            'atendimento_id' => $atendimentoId,
            'tipo' => 'servico',
            'base_valor' => $base,
            'percentual' => $percentual,
            'valor' => $valor,
            'status' => 'pendente',
            'data' => date('Y-m-d', strtotime((string) $atendimento['data'])),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function forVenda(int $vendaId): void
    {
        $venda = Database::fetch(
            'SELECT v.*, p.comissao_percentual AS profissional_percentual
               FROM vendas v
               LEFT JOIN profissionais p ON p.id = v.profissional_id
              WHERE v.id = ?',
            [$vendaId]
        );

        if (!$venda || empty($venda['profissional_id'])) {
            return;
        }

        $existente = Database::fetch('SELECT id FROM comissoes WHERE venda_id = ? LIMIT 1', [$vendaId]);
        if ($existente) {
            return;
        }

        $percentual = (float) ($venda['profissional_percentual'] ?? 0);
        $base = (float) $venda['total'];
        $valor = round($base * $percentual / 100, 2);
        if ($valor <= 0) {
            return;
        }

        Database::insert('comissoes', [
            'profissional_id' => (int) $venda['profissional_id'],
            'venda_id' => $vendaId,
            'tipo' => 'produto',
            'base_valor' => $base,
            'percentual' => $percentual,
            'valor' => $valor,
            'status' => 'pendente',
            'data' => date('Y-m-d', strtotime((string) $venda['data'])),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
