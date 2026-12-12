<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

/**
 * Dashboard com indicadores e graficos em tempo real.
 */
class DashboardController extends Controller
{
    public function index(): void
    {
        $dados = $this->dadosDashboard();
        $this->view('admin/dashboard', $dados, 'admin');
    }

    public function dados(): void
    {
        $this->json(['ok' => true] + $this->dadosDashboard());
    }

    private function dadosDashboard(): array
    {
        $mesAtual = (int) date('m');
        $anoAtual = (int) date('Y');

        $stats = [
            'clientes' => (int) Database::fetchColumn('SELECT COUNT(*) FROM clientes WHERE ativo = 1'),
            'agendamentos_hoje' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM agendamentos WHERE data = CURDATE() AND status IN ('pendente','confirmado','concluido')"
            ),
            'pendentes' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM agendamentos WHERE status = 'pendente' AND data >= CURDATE()"
            ),
            'confirmados' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM agendamentos WHERE status = 'confirmado' AND data >= CURDATE()"
            ),
            'concluidos_mes' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM agendamentos WHERE status = 'concluido' AND MONTH(data) = ? AND YEAR(data) = ?",
                [$mesAtual, $anoAtual]
            ),
            'cancelados_mes' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM agendamentos WHERE status = 'cancelado' AND MONTH(data) = ? AND YEAR(data) = ?",
                [$mesAtual, $anoAtual]
            ),
            'faturamento_dia' => (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE DATE(data) = CURDATE()'
            ),
            'faturamento_mes' => (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE MONTH(data) = ? AND YEAR(data) = ?',
                [$mesAtual, $anoAtual]
            ),
            'despesas_mes' => (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM despesas WHERE MONTH(data) = ? AND YEAR(data) = ?',
                [$mesAtual, $anoAtual]
            ),
            'comissoes_mes' => (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM comissoes WHERE MONTH(data) = ? AND YEAR(data) = ?',
                [$mesAtual, $anoAtual]
            ),
            'estoque_baixo' => (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND estoque <= estoque_minimo'
            ),
            'a_receber' => (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(valor),0) FROM contas_receber WHERE status = 'pendente'"
            ),
            'a_pagar' => (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(valor),0) FROM contas_pagar WHERE status = 'pendente'"
            ),
            'compras_pendentes' => (int) Database::fetchColumn(
                "SELECT COUNT(*) FROM compras WHERE status = 'pendente'"
            ),
            'compras_pendentes_valor' => (float) Database::fetchColumn(
                "SELECT COALESCE(SUM(total),0) FROM compras WHERE status = 'pendente'"
            ),
        ];

        $stats['lucro_estimado'] = $stats['faturamento_mes'] - $stats['despesas_mes'] - $stats['comissoes_mes'];
        $stats['ticket_medio'] = $stats['concluidos_mes'] > 0
            ? $stats['faturamento_mes'] / max(1, $stats['concluidos_mes'])
            : 0;

        $proximos = Database::fetchAll(
            "SELECT a.*, c.nome AS cliente_nome, c.whatsapp AS cliente_whatsapp,
                    s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.data >= CURDATE() AND a.status IN ('pendente','confirmado')
              ORDER BY a.data ASC, a.hora_inicio ASC
              LIMIT 8"
        );

        $topServicos = Database::fetchAll(
            "SELECT s.nome, COUNT(*) AS total
               FROM agendamentos a
               INNER JOIN servicos s ON s.id = a.servico_id
              WHERE a.status IN ('concluido','confirmado','pendente') AND a.data >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
              GROUP BY s.id, s.nome
              ORDER BY total DESC
              LIMIT 5"
        );

        $topProfissionais = Database::fetchAll(
            "SELECT p.nome, COUNT(*) AS total
               FROM agendamentos a
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.status = 'concluido' AND a.data >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
              GROUP BY p.id, p.nome
              ORDER BY total DESC
              LIMIT 5"
        );

        $estoqueBaixo = Database::fetchAll(
            'SELECT id, nome, estoque, estoque_minimo FROM produtos
              WHERE ativo = 1 AND estoque <= estoque_minimo
              ORDER BY estoque ASC LIMIT 8'
        );

        // Faturamento dos ultimos 7 dias
        $labels7 = [];
        $valores7 = [];
        $agendamentos7 = [];
        for ($i = 6; $i >= 0; $i--) {
            $dia = date('Y-m-d', strtotime('-' . $i . ' days'));
            $labels7[] = date('d/m', strtotime($dia));
            $valores7[] = (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE DATE(data) = ?',
                [$dia]
            );
            $agendamentos7[] = (int) Database::fetchColumn(
                'SELECT COUNT(*) FROM agendamentos WHERE data = ? AND status <> "cancelado"',
                [$dia]
            );
        }

        // Faturamento dos ultimos 6 meses
        $labelsMes = [];
        $valoresMes = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime(date('Y-m-01') . ' -' . $i . ' months');
            $labelsMes[] = mes_nome((int) date('n', $ts)) . '/' . date('y', $ts);
            $valoresMes[] = (float) Database::fetchColumn(
                'SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE MONTH(data) = ? AND YEAR(data) = ?',
                [(int) date('n', $ts), (int) date('Y', $ts)]
            );
        }

        $statusMes = Database::fetchAll(
            "SELECT status, COUNT(*) AS total FROM agendamentos
              WHERE MONTH(data) = ? AND YEAR(data) = ?
              GROUP BY status",
            [$mesAtual, $anoAtual]
        );

        $aniversariantes = Database::fetchAll(
            'SELECT id, nome, whatsapp, data_nascimento FROM clientes
              WHERE ativo = 1 AND MONTH(data_nascimento) = ?
              ORDER BY DAY(data_nascimento)',
            [$mesAtual]
        );

        return [
            'titulo' => 'Dashboard',
            'stats' => $stats,
            'proximos' => $proximos,
            'topServicos' => $topServicos,
            'topProfissionais' => $topProfissionais,
            'estoqueBaixo' => $estoqueBaixo,
            'aniversariantes' => $aniversariantes,
            'chart' => [
                'labels7' => $labels7,
                'valores7' => $valores7,
                'agendamentos7' => $agendamentos7,
                'labelsMes' => $labelsMes,
                'valoresMes' => $valoresMes,
                'topServicos' => $topServicos,
                'statusMes' => $statusMes,
            ],
        ];
    }
}
