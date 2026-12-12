<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Gestao e pagamento de comissoes dos profissionais.
 */
class ComissaoController extends Controller
{
    public function index(): void
    {
        $profissionalId = (int) ($_GET['profissional_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));

        $where = ['c.data BETWEEN ? AND ?'];
        $params = [$inicio, $fim];
        if ($profissionalId > 0) {
            $where[] = 'c.profissional_id = ?';
            $params[] = $profissionalId;
        }
        if (in_array($status, ['pendente', 'paga'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }

        $comissoes = Database::fetchAll(
            'SELECT c.*, p.nome AS profissional_nome,
                    s.nome AS servico_nome, cl.nome AS cliente_nome,
                    a.codigo AS agendamento_codigo
               FROM comissoes c
               INNER JOIN profissionais p ON p.id = c.profissional_id
               LEFT JOIN atendimentos at ON at.id = c.atendimento_id
               LEFT JOIN agendamentos a ON a.id = at.agendamento_id
               LEFT JOIN servicos s ON s.id = a.servico_id
               LEFT JOIN clientes cl ON cl.id = at.cliente_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY c.data DESC, c.id DESC',
            $params
        );

        $totais = ['pendente' => 0.0, 'paga' => 0.0, 'geral' => 0.0];
        foreach ($comissoes as $comissao) {
            $totais[$comissao['status']] += (float) $comissao['valor'];
            $totais['geral'] += (float) $comissao['valor'];
        }

        $porProfissional = Database::fetchAll(
            "SELECT p.id, p.nome,
                    COALESCE(SUM(CASE WHEN c.status = 'pendente' THEN c.valor END),0) AS pendente,
                    COALESCE(SUM(CASE WHEN c.status = 'paga' THEN c.valor END),0) AS pago
               FROM profissionais p
               LEFT JOIN comissoes c ON c.profissional_id = p.id AND c.data BETWEEN ? AND ?
              GROUP BY p.id, p.nome
              ORDER BY pendente DESC, p.nome",
            [$inicio, $fim]
        );

        $this->view('admin/comissoes/index', [
            'titulo' => 'Comissoes',
            'comissoes' => $comissoes,
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais ORDER BY nome'),
            'filtros' => ['profissional_id' => $profissionalId, 'status' => $status, 'inicio' => $inicio, 'fim' => $fim],
            'totais' => $totais,
            'porProfissional' => $porProfissional,
        ], 'admin');
    }

    public function pagar(string $id): void
    {
        $comissao = Database::fetch(
            'SELECT c.*, p.nome AS profissional_nome FROM comissoes c
               INNER JOIN profissionais p ON p.id = c.profissional_id WHERE c.id = ?',
            [(int) $id]
        );
        if (!$comissao) {
            flash('danger', 'Comissao nao encontrada.');
            $this->redirect('admin/comissoes');
        }
        if ($comissao['status'] === 'paga') {
            flash('warning', 'Esta comissao ja foi paga.');
            $this->redirect('admin/comissoes');
        }

        $forma = (string) Request::input('forma_pagamento', 'pix');

        Database::transaction(function () use ($comissao, $forma) {
            Database::update('comissoes', [
                'status' => 'paga',
                'pago_em' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => (int) $comissao['id']]);

            Database::insert('despesas', [
                'descricao' => 'Comissao de ' . $comissao['profissional_nome'] . ' (#' . $comissao['id'] . ')',
                'categoria' => 'Comissoes',
                'valor' => (float) $comissao['valor'],
                'data' => date('Y-m-d'),
                'forma_pagamento' => $forma,
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
            if ($caixa) {
                Database::insert('caixa_movimentos', [
                    'caixa_id' => (int) $caixa['id'],
                    'tipo' => 'saida',
                    'descricao' => 'Comissao: ' . $comissao['profissional_nome'],
                    'valor' => (float) $comissao['valor'],
                    'forma_pagamento' => $forma,
                    'referencia_tipo' => 'comissao',
                    'referencia_id' => (int) $comissao['id'],
                    'usuario_id' => Auth::id(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });

        Audit::log('pagar', 'comissoes', 'Comissao #' . $id . ' paga para ' . $comissao['profissional_nome']);
        flash('success', 'Comissao paga e lancada nas despesas.');
        $this->redirect('admin/comissoes');
    }

    public function pagarPeriodo(): void
    {
        $profissionalId = (int) Request::input('profissional_id', 0);
        $inicio = (string) Request::input('inicio', date('Y-m-01'));
        $fim = (string) Request::input('fim', date('Y-m-t'));
        $forma = (string) Request::input('forma_pagamento', 'pix');

        if ($profissionalId <= 0) {
            flash('danger', 'Selecione o profissional.');
            $this->redirect('admin/comissoes');
        }

        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ?', [$profissionalId]);
        $pendentes = Database::fetchAll(
            "SELECT * FROM comissoes WHERE profissional_id = ? AND status = 'pendente' AND data BETWEEN ? AND ?",
            [$profissionalId, $inicio, $fim]
        );

        if ($pendentes === []) {
            flash('warning', 'Nao ha comissoes pendentes neste periodo.');
            $this->redirect('admin/comissoes?profissional_id=' . $profissionalId . '&inicio=' . $inicio . '&fim=' . $fim);
        }

        $total = 0.0;
        foreach ($pendentes as $pendente) {
            $total += (float) $pendente['valor'];
        }

        Database::transaction(function () use ($pendentes, $profissional, $total, $inicio, $fim, $forma) {
            foreach ($pendentes as $pendente) {
                Database::update('comissoes', [
                    'status' => 'paga',
                    'pago_em' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => (int) $pendente['id']]);
            }

            Database::insert('despesas', [
                'descricao' => 'Comissoes de ' . $profissional['nome'] . ' (' . date_br($inicio) . ' a ' . date_br($fim) . ')',
                'categoria' => 'Comissoes',
                'valor' => $total,
                'data' => date('Y-m-d'),
                'forma_pagamento' => $forma,
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
            if ($caixa) {
                Database::insert('caixa_movimentos', [
                    'caixa_id' => (int) $caixa['id'],
                    'tipo' => 'saida',
                    'descricao' => 'Comissoes de ' . $profissional['nome'],
                    'valor' => $total,
                    'forma_pagamento' => $forma,
                    'referencia_tipo' => 'comissoes_periodo',
                    'usuario_id' => Auth::id(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });

        Audit::log('pagar', 'comissoes', 'Comissoes de ' . $profissional['nome'] . ' pagas no total de ' . money($total));
        flash('success', count($pendentes) . ' comissoes pagas. Total: ' . money($total));
        $this->redirect('admin/comissoes');
    }
}
