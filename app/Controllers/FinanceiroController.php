<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Contas a receber, contas a pagar, despesas, caixa e fluxo financeiro.
 */
class FinanceiroController extends Controller
{
    public function index(): void
    {
        $this->redirect('admin/financeiro/receber');
    }

    public function receber(): void
    {
        $status = (string) ($_GET['status'] ?? 'pendente');
        $inicio = trim((string) ($_GET['inicio'] ?? ''));
        $fim = trim((string) ($_GET['fim'] ?? ''));

        $where = [];
        $params = [];
        if ($inicio !== '') {
            $where[] = 'cr.vencimento >= ?';
            $params[] = $inicio;
        }
        if ($fim !== '') {
            $where[] = 'cr.vencimento <= ?';
            $params[] = $fim;
        }
        if (in_array($status, ['pendente', 'paga', 'cancelado'], true)) {
            $where[] = 'cr.status = ?';
            $params[] = $status;
        }

        $contas = Database::fetchAll(
            'SELECT cr.*, c.nome AS cliente_nome,
                    (SELECT COUNT(*) FROM pagamentos p WHERE p.conta_receber_id = cr.id) AS pagamentos_count
               FROM contas_receber cr
               LEFT JOIN clientes c ON c.id = cr.cliente_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '') . '
              ORDER BY cr.vencimento, cr.id',
            $params
        );

        $resumo = Database::fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor END),0) AS pendente,
                COALESCE(SUM(CASE WHEN status = 'paga' THEN valor END),0) AS pago
             FROM contas_receber" . $this->periodoResumo($inicio, $fim),
            $this->periodoParams($inicio, $fim)
        );

        $this->view('admin/financeiro/receber', [
            'titulo' => 'Contas a Receber',
            'contas' => $contas,
            'filtros' => ['status' => $status, 'inicio' => $inicio, 'fim' => $fim],
            'resumo' => $resumo,
        ], 'admin');
    }

    public function receberDetalhes(string $id): void
    {
        $conta = Database::fetch(
            'SELECT cr.*, c.nome AS cliente_nome
               FROM contas_receber cr
               LEFT JOIN clientes c ON c.id = cr.cliente_id
              WHERE cr.id = ?',
            [(int) $id]
        );
        if (!$conta) {
            $this->json(['ok' => false, 'message' => 'Conta nao encontrada.'], 404);
        }

        $pagamentos = Database::fetchAll(
            'SELECT p.*, u.nome AS usuario_nome
               FROM pagamentos p
               LEFT JOIN usuarios u ON u.id = p.usuario_id
              WHERE p.conta_receber_id = ?
              ORDER BY p.id',
            [(int) $id]
        );
        $totalPago = 0.0;
        foreach ($pagamentos as $p) {
            $totalPago += (float) $p['valor'];
        }

        $formas = [
            'dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito',
            'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro',
        ];

        $this->json([
            'ok' => true,
            'conta' => [
                'id' => (int) $conta['id'],
                'descricao' => $conta['descricao'],
                'cliente' => $conta['cliente_nome'] ?: 'Consumidor final',
                'vencimento' => date_br($conta['vencimento']),
                'vencida' => $conta['status'] === 'pendente' && $conta['vencimento'] < date('Y-m-d'),
                'valor' => money($conta['valor']),
                'status' => $conta['status'],
                'pago_em' => $conta['pago_em'] ? datetime_br($conta['pago_em']) : '—',
                'atendimento' => $conta['atendimento_id'] ? '#' . $conta['atendimento_id'] : '—',
                'venda' => $conta['venda_id'] ? '#' . $conta['venda_id'] : '—',
                'total_pago' => money($totalPago),
                'criado_em' => datetime_br($conta['created_at']),
            ],
            'pagamentos' => array_map(static fn (array $p): array => [
                'data' => datetime_br($p['data']),
                'valor' => money($p['valor']),
                'forma' => $formas[$p['forma_pagamento']] ?? ucfirst((string) $p['forma_pagamento']),
                'usuario' => $p['usuario_nome'] ?: 'Sistema',
            ], $pagamentos),
        ]);
    }

    public function excluirReceber(string $id): void
    {
        $conta = Database::fetch('SELECT * FROM contas_receber WHERE id = ?', [(int) $id]);
        if (!$conta) {
            flash('danger', 'Conta nao encontrada.');
            $this->redirect('admin/financeiro/receber');
        }

        $pagamentos = (int) Database::fetchColumn('SELECT COUNT(*) FROM pagamentos WHERE conta_receber_id = ?', [(int) $id]);
        if ($conta['status'] === 'paga' || $pagamentos > 0) {
            flash('warning', 'Esta conta possui pagamento vinculado. Exclua antes o pagamento no Fluxo de Caixa para reverte-la.');
            $this->back();
        }

        Database::delete('contas_receber', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'financeiro', 'Conta a receber #' . $id . ' excluida');
        flash('success', 'Conta a receber excluida.');
        $this->back();
    }

    public function pagarReceber(string $id): void
    {
        $conta = Database::fetch('SELECT * FROM contas_receber WHERE id = ?', [(int) $id]);
        if (!$conta) {
            flash('danger', 'Conta nao encontrada.');
            $this->redirect('admin/financeiro/receber');
        }
        if ($conta['status'] !== 'pendente') {
            flash('warning', 'Esta conta nao esta pendente.');
            $this->redirect('admin/financeiro/receber');
        }

        $forma = (string) Request::input('forma_pagamento', 'dinheiro');
        $valor = (float) str_replace(',', '.', (string) Request::input('valor', (string) $conta['valor']));
        if ($valor <= 0) {
            $valor = (float) $conta['valor'];
        }
        if ($valor > (float) $conta['valor'] + 0.001) {
            flash('danger', 'O valor recebido nao pode ser maior que o valor da conta.');
            $this->back();
        }

        Database::transaction(function () use ($conta, $valor, $forma) {
            Database::insert('pagamentos', [
                'atendimento_id' => $conta['atendimento_id'],
                'venda_id' => $conta['venda_id'],
                'conta_receber_id' => (int) $conta['id'],
                'valor' => $valor,
                'forma_pagamento' => $forma,
                'data' => date('Y-m-d H:i:s'),
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            Database::update('contas_receber', [
                'status' => 'paga',
                'pago_em' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => (int) $conta['id']]);

            if (!empty($conta['venda_id'])) {
                Database::update('vendas', ['status' => 'paga'], "id = :id AND status = 'pendente'", ['id' => (int) $conta['venda_id']]);
            }

            $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
            if ($caixa) {
                Database::insert('caixa_movimentos', [
                    'caixa_id' => (int) $caixa['id'],
                    'tipo' => 'entrada',
                    'descricao' => 'Recebimento: ' . $conta['descricao'],
                    'valor' => $valor,
                    'forma_pagamento' => $forma,
                    'referencia_tipo' => 'conta_receber',
                    'referencia_id' => (int) $conta['id'],
                    'usuario_id' => Auth::id(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });

        Audit::log('receber', 'financeiro', 'Conta a receber #' . $id . ' baixada');
        flash('success', 'Recebimento registrado com sucesso.');
        $this->redirect('admin/financeiro/receber');
    }

    public function pagar(): void
    {
        $status = (string) ($_GET['status'] ?? 'pendente');
        $inicio = trim((string) ($_GET['inicio'] ?? ''));
        $fim = trim((string) ($_GET['fim'] ?? ''));

        $where = [];
        $params = [];
        if ($inicio !== '') {
            $where[] = 'cp.vencimento >= ?';
            $params[] = $inicio;
        }
        if ($fim !== '') {
            $where[] = 'cp.vencimento <= ?';
            $params[] = $fim;
        }
        if (in_array($status, ['pendente', 'paga', 'cancelado'], true)) {
            $where[] = 'cp.status = ?';
            $params[] = $status;
        }

        $contas = Database::fetchAll(
            'SELECT cp.*, f.razao_social AS fornecedor_nome
               FROM contas_pagar cp
               LEFT JOIN fornecedores f ON f.id = cp.fornecedor_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '') . '
              ORDER BY cp.vencimento, cp.id',
            $params
        );

        $resumo = Database::fetch(
            "SELECT
                COALESCE(SUM(CASE WHEN status = 'pendente' THEN valor END),0) AS pendente,
                COALESCE(SUM(CASE WHEN status = 'paga' THEN valor END),0) AS pago
             FROM contas_pagar" . $this->periodoResumo($inicio, $fim),
            $this->periodoParams($inicio, $fim)
        );

        $this->view('admin/financeiro/pagar', [
            'titulo' => 'Contas a Pagar',
            'contas' => $contas,
            'filtros' => ['status' => $status, 'inicio' => $inicio, 'fim' => $fim],
            'resumo' => $resumo,
        ], 'admin');
    }

    public function novaConta(): void
    {
        $this->view('admin/financeiro/conta_form', [
            'titulo' => 'Nova Conta a Pagar',
            'fornecedores' => Database::fetchAll('SELECT id, razao_social, nome_fantasia FROM fornecedores WHERE ativo = 1 ORDER BY razao_social'),
        ], 'admin');
    }

    public function storeConta(): void
    {
        $data = $this->validate(Request::all(), [
            'descricao' => 'required|min:3|max:200',
            'valor' => 'required|numeric',
            'vencimento' => 'required|date',
        ]);

        $id = Database::insert('contas_pagar', [
            'fornecedor_id' => (int) Request::input('fornecedor_id', 0) ?: null,
            'descricao' => trim((string) Request::input('descricao', '')),
            'categoria' => trim((string) Request::input('categoria', '')) ?: null,
            'valor' => (float) str_replace(',', '.', (string) Request::input('valor', '0')),
            'vencimento' => (string) Request::input('vencimento'),
            'status' => 'pendente',
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'financeiro', 'Conta a pagar #' . $id . ' criada');
        flash('success', 'Conta a pagar registrada.');
        $this->redirect('admin/financeiro/pagar');
    }

    public function quitarConta(string $id): void
    {
        $conta = Database::fetch('SELECT * FROM contas_pagar WHERE id = ?', [(int) $id]);
        if (!$conta) {
            flash('danger', 'Conta nao encontrada.');
            $this->redirect('admin/financeiro/pagar');
        }
        if ($conta['status'] !== 'pendente') {
            flash('warning', 'Esta conta nao esta pendente.');
            $this->redirect('admin/financeiro/pagar');
        }

        $forma = (string) Request::input('forma_pagamento', 'dinheiro');
        $valor = (float) $conta['valor'];

        Database::transaction(function () use ($conta, $forma, $valor) {
            Database::insert('pagamentos', [
                'conta_pagar_id' => (int) $conta['id'],
                'valor' => $valor,
                'forma_pagamento' => $forma,
                'data' => date('Y-m-d H:i:s'),
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            Database::update('contas_pagar', [
                'status' => 'paga',
                'pago_em' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => (int) $conta['id']]);

            // Registra a saida efetiva no fluxo de despesas
            Database::insert('despesas', [
                'descricao' => 'Pagamento: ' . $conta['descricao'],
                'categoria' => $conta['categoria'] ?: 'Contas a pagar',
                'valor' => $valor,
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
                    'descricao' => 'Pagamento: ' . $conta['descricao'],
                    'valor' => $valor,
                    'forma_pagamento' => $forma,
                    'referencia_tipo' => 'conta_pagar',
                    'referencia_id' => (int) $conta['id'],
                    'usuario_id' => Auth::id(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });

        Audit::log('pagar', 'financeiro', 'Conta a pagar #' . $id . ' quitada');
        flash('success', 'Conta paga e lancada nas despesas.');
        $this->redirect('admin/financeiro/pagar');
    }

    public function excluirConta(string $id): void
    {
        $conta = Database::fetch('SELECT status FROM contas_pagar WHERE id = ?', [(int) $id]);
        if (!$conta) {
            flash('danger', 'Conta nao encontrada.');
            $this->redirect('admin/financeiro/pagar');
        }
        if ($conta['status'] === 'paga') {
            flash('danger', 'Contas pagas nao podem ser excluidas (histórico).');
            $this->redirect('admin/financeiro/pagar');
        }

        Database::delete('contas_pagar', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'financeiro', 'Conta a pagar #' . $id . ' excluida');
        flash('success', 'Conta excluida.');
        $this->redirect('admin/financeiro/pagar');
    }

    public function despesas(): void
    {
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));

        $despesas = Database::fetchAll(
            'SELECT d.*, u.nome AS usuario_nome
               FROM despesas d
               LEFT JOIN usuarios u ON u.id = d.usuario_id
              WHERE d.data BETWEEN ? AND ?
              ORDER BY d.data DESC, d.id DESC',
            [$inicio, $fim]
        );

        $total = 0.0;
        foreach ($despesas as $despesa) {
            $total += (float) $despesa['valor'];
        }

        $this->view('admin/financeiro/despesas', [
            'titulo' => 'Despesas',
            'despesas' => $despesas,
            'inicio' => $inicio,
            'fim' => $fim,
            'total' => $total,
        ], 'admin');
    }

    public function storeDespesa(): void
    {
        $this->validate(Request::all(), [
            'descricao' => 'required|min:3|max:200',
            'valor' => 'required|numeric',
            'data' => 'required|date',
        ]);

        $id = Database::insert('despesas', [
            'descricao' => trim((string) Request::input('descricao', '')),
            'categoria' => trim((string) Request::input('categoria', '')) ?: null,
            'valor' => (float) str_replace(',', '.', (string) Request::input('valor', '0')),
            'data' => (string) Request::input('data'),
            'forma_pagamento' => (string) Request::input('forma_pagamento', 'dinheiro'),
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
            'usuario_id' => Auth::id(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
        if ($caixa) {
            Database::insert('caixa_movimentos', [
                'caixa_id' => (int) $caixa['id'],
                'tipo' => 'saida',
                'descricao' => 'Despesa: ' . Request::input('descricao'),
                'valor' => (float) str_replace(',', '.', (string) Request::input('valor', '0')),
                'forma_pagamento' => (string) Request::input('forma_pagamento', 'dinheiro'),
                'referencia_tipo' => 'despesa',
                'referencia_id' => $id,
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        Audit::log('criar', 'financeiro', 'Despesa #' . $id . ' registrada');
        flash('success', 'Despesa registrada.');
        $this->redirect('admin/financeiro/despesas');
    }

    public function excluirDespesa(string $id): void
    {
        Database::delete('despesas', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'financeiro', 'Despesa #' . $id . ' excluida');
        flash('success', 'Despesa excluida.');
        $this->redirect('admin/financeiro/despesas');
    }

    public function caixa(): void
    {
        $caixaAberto = Database::fetch("SELECT * FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
        $movimentos = [];
        $totais = ['entradas' => 0.0, 'saidas' => 0.0];
        if ($caixaAberto) {
            $movimentos = Database::fetchAll(
                'SELECT cm.*, u.nome AS usuario_nome FROM caixa_movimentos cm
                   LEFT JOIN usuarios u ON u.id = cm.usuario_id
                  WHERE cm.caixa_id = ? ORDER BY cm.created_at DESC',
                [(int) $caixaAberto['id']]
            );
            foreach ($movimentos as $movimento) {
                if ($movimento['tipo'] === 'entrada') {
                    $totais['entradas'] += (float) $movimento['valor'];
                } else {
                    $totais['saidas'] += (float) $movimento['valor'];
                }
            }
        }

        $historico = Database::fetchAll(
            "SELECT * FROM caixa WHERE status = 'fechado' ORDER BY id DESC LIMIT 30"
        );

        $this->view('admin/financeiro/caixa', [
            'titulo' => 'Caixa',
            'caixaAberto' => $caixaAberto,
            'movimentos' => $movimentos,
            'totais' => $totais,
            'historico' => $historico,
        ], 'admin');
    }

    public function abrirCaixa(): void
    {
        $aberto = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' LIMIT 1");
        if ($aberto) {
            flash('warning', 'Ja existe um caixa aberto.');
            $this->redirect('admin/financeiro/caixa');
        }

        $valor = (float) str_replace(',', '.', (string) Request::input('valor_abertura', '0'));
        $id = Database::insert('caixa', [
            'usuario_id' => Auth::id(),
            'data_abertura' => date('Y-m-d H:i:s'),
            'valor_abertura' => $valor,
            'status' => 'aberto',
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
        ]);

        Audit::log('abrir', 'caixa', 'Caixa #' . $id . ' aberto com ' . money($valor));
        flash('success', 'Caixa aberto com sucesso.');
        $this->redirect('admin/financeiro/caixa');
    }

    public function fecharCaixa(): void
    {
        $caixa = Database::fetch("SELECT * FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
        if (!$caixa) {
            flash('danger', 'Nao ha caixa aberto.');
            $this->redirect('admin/financeiro/caixa');
        }

        $entradas = (float) Database::fetchColumn("SELECT COALESCE(SUM(valor),0) FROM caixa_movimentos WHERE caixa_id = ? AND tipo = 'entrada'", [(int) $caixa['id']]);
        $saidas = (float) Database::fetchColumn("SELECT COALESCE(SUM(valor),0) FROM caixa_movimentos WHERE caixa_id = ? AND tipo = 'saida'", [(int) $caixa['id']]);
        $saldo = (float) $caixa['valor_abertura'] + $entradas - $saidas;
        $valorFechamento = (float) str_replace(',', '.', (string) Request::input('valor_fechamento', (string) $saldo));

        Database::update('caixa', [
            'data_fechamento' => date('Y-m-d H:i:s'),
            'valor_fechamento' => $valorFechamento,
            'saldo_sistema' => $saldo,
            'status' => 'fechado',
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: $caixa['observacoes'],
        ], 'id = :id', ['id' => (int) $caixa['id']]);

        Audit::log('fechar', 'caixa', 'Caixa #' . $caixa['id'] . ' fechado. Saldo sistema ' . money($saldo));
        flash('success', 'Caixa fechado. Saldo do sistema: ' . money($saldo) . ' | Informado: ' . money($valorFechamento));
        $this->redirect('admin/financeiro/caixa');
    }

    public function caixaDetalhes(string $id): void
    {
        $caixa = Database::fetch(
            'SELECT c.*, u.nome AS usuario_nome
               FROM caixa c
               LEFT JOIN usuarios u ON u.id = c.usuario_id
              WHERE c.id = ?',
            [(int) $id]
        );
        if (!$caixa) {
            $this->json(['ok' => false, 'message' => 'Caixa nao encontrado.'], 404);
        }

        $movimentos = Database::fetchAll(
            'SELECT m.*, u.nome AS usuario_nome
               FROM caixa_movimentos m
               LEFT JOIN usuarios u ON u.id = m.usuario_id
              WHERE m.caixa_id = ?
              ORDER BY m.created_at, m.id',
            [(int) $id]
        );

        $entradas = 0.0;
        $saidas = 0.0;
        foreach ($movimentos as $m) {
            if ($m['tipo'] === 'entrada') {
                $entradas += (float) $m['valor'];
            } else {
                $saidas += (float) $m['valor'];
            }
        }

        $this->json([
            'ok' => true,
            'caixa' => [
                'id' => (int) $caixa['id'],
                'status' => $caixa['status'],
                'usuario' => $caixa['usuario_nome'] ?: 'Sistema',
                'abertura' => datetime_br($caixa['data_abertura']),
                'fechamento' => $caixa['data_fechamento'] ? datetime_br($caixa['data_fechamento']) : '—',
                'valor_abertura' => money($caixa['valor_abertura']),
                'saldo_sistema' => money($caixa['saldo_sistema']),
                'valor_fechamento' => money($caixa['valor_fechamento']),
                'diferenca' => money((float) $caixa['valor_fechamento'] - (float) $caixa['saldo_sistema']),
                'observacoes' => $caixa['observacoes'] ?: '—',
            ],
            'totais' => [
                'entradas' => money($entradas),
                'saidas' => money($saidas),
            ],
            'movimentos' => array_map(static fn (array $m): array => [
                'data' => datetime_br($m['created_at']),
                'tipo' => $m['tipo'],
                'descricao' => $m['descricao'],
                'forma' => $m['forma_pagamento'] ?: '—',
                'usuario' => $m['usuario_nome'] ?: 'Sistema',
                'valor' => money($m['valor']),
            ], $movimentos),
        ]);
    }

    public function excluirCaixa(string $id): void
    {
        $caixa = Database::fetch('SELECT * FROM caixa WHERE id = ?', [(int) $id]);
        if (!$caixa) {
            flash('danger', 'Caixa nao encontrado.');
            $this->redirect('admin/financeiro/caixa');
        }
        if ($caixa['status'] !== 'fechado') {
            flash('warning', 'Apenas caixas fechados podem ser excluidos do historico.');
            $this->redirect('admin/financeiro/caixa');
        }

        Database::delete('caixa', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'caixa', 'Caixa #' . $id . ' excluido do historico');
        flash('success', 'Registro do caixa excluido do historico.');
        $this->redirect('admin/financeiro/caixa');
    }

    public function fluxo(): void
    {
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));

        $entradas = Database::fetchAll(
            "SELECT p.*, 'entrada' AS fluxo_tipo,
                    COALESCE(c.nome, 'Consumidor final') AS origem,
                    CASE WHEN p.venda_id IS NOT NULL THEN 'Venda de produtos' ELSE 'Atendimento / servico' END AS descricao
               FROM pagamentos p
               LEFT JOIN atendimentos at ON at.id = p.atendimento_id
               LEFT JOIN clientes c ON c.id = at.cliente_id
              WHERE DATE(p.data) BETWEEN ? AND ? AND p.conta_pagar_id IS NULL",
            [$inicio, $fim]
        );

        $saidas = Database::fetchAll(
            "SELECT d.*, 'saida' AS fluxo_tipo, d.descricao, d.categoria
               FROM despesas d
              WHERE d.data BETWEEN ? AND ?",
            [$inicio, $fim]
        );

        $movimentos = array_merge($entradas, $saidas);
        usort($movimentos, function (array $a, array $b): int {
            $dataA = $a['fluxo_tipo'] === 'entrada' ? $a['data'] : $a['data'] . ' 00:00:00';
            $dataB = $b['fluxo_tipo'] === 'entrada' ? $b['data'] : $b['data'] . ' 00:00:00';
            return strcmp($dataB, $dataA);
        });

        $totalEntradas = (float) Database::fetchColumn(
            'SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE DATE(data) BETWEEN ? AND ? AND conta_pagar_id IS NULL',
            [$inicio, $fim]
        );
        $totalSaidas = (float) Database::fetchColumn(
            'SELECT COALESCE(SUM(valor),0) FROM despesas WHERE data BETWEEN ? AND ?',
            [$inicio, $fim]
        );

        $this->view('admin/financeiro/fluxo', [
            'titulo' => 'Fluxo de Caixa',
            'movimentos' => $movimentos,
            'inicio' => $inicio,
            'fim' => $fim,
            'totalEntradas' => $totalEntradas,
            'totalSaidas' => $totalSaidas,
            'saldo' => $totalEntradas - $totalSaidas,
        ], 'admin');
    }

    public function pagamentoDetalhes(string $id): void
    {
        $pagamento = Database::fetch(
            'SELECT p.*, u.nome AS usuario_nome,
                    c.nome AS cliente_nome,
                    cr.status AS conta_status,
                    v.status AS venda_status
               FROM pagamentos p
               LEFT JOIN usuarios u ON u.id = p.usuario_id
               LEFT JOIN atendimentos at ON at.id = p.atendimento_id
               LEFT JOIN clientes c ON c.id = at.cliente_id
               LEFT JOIN contas_receber cr ON cr.id = p.conta_receber_id
               LEFT JOIN vendas v ON v.id = p.venda_id
              WHERE p.id = ?',
            [(int) $id]
        );
        if (!$pagamento) {
            $this->json(['ok' => false, 'message' => 'Pagamento nao encontrado.'], 404);
        }

        $formas = [
            'dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito',
            'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro',
        ];

        $this->json([
            'ok' => true,
            'pagamento' => [
                'id' => (int) $pagamento['id'],
                'data' => datetime_br($pagamento['data']),
                'valor' => money($pagamento['valor']),
                'forma' => $formas[$pagamento['forma_pagamento']] ?? ucfirst((string) $pagamento['forma_pagamento']),
                'descricao' => $pagamento['venda_id'] !== null ? 'Venda de produtos' : 'Atendimento / servico',
                'cliente' => $pagamento['cliente_nome'] ?: 'Consumidor final',
                'usuario' => $pagamento['usuario_nome'] ?: 'Sistema',
                'atendimento' => $pagamento['atendimento_id'] ? '#' . $pagamento['atendimento_id'] : '—',
                'conta' => $pagamento['conta_receber_id'] ? '#' . $pagamento['conta_receber_id'] . ' (' . ($pagamento['conta_status'] ?? '—') . ')' : '—',
                'venda' => $pagamento['venda_id'] ? '#' . $pagamento['venda_id'] . ' (' . ($pagamento['venda_status'] ?? '—') . ')' : '—',
            ],
        ]);
    }

    public function excluirPagamento(string $id): void
    {
        $pagamento = Database::fetch('SELECT * FROM pagamentos WHERE id = ?', [(int) $id]);
        if (!$pagamento) {
            flash('danger', 'Pagamento nao encontrado.');
            $this->redirect('admin/financeiro/fluxo');
        }

        Database::transaction(function () use ($pagamento) {
            Database::delete('pagamentos', 'id = ?', [(int) $pagamento['id']]);

            if (!empty($pagamento['conta_receber_id'])) {
                Database::update('contas_receber', [
                    'status' => 'pendente',
                    'pago_em' => null,
                ], "id = :id AND status = 'paga'", ['id' => (int) $pagamento['conta_receber_id']]);
            }

            if (!empty($pagamento['venda_id'])) {
                Database::update('vendas', [
                    'status' => 'pendente',
                ], "id = :id AND status = 'paga'", ['id' => (int) $pagamento['venda_id']]);
            }
        });

        Audit::log('excluir', 'financeiro', 'Pagamento #' . $id . ' excluido do fluxo de caixa');
        flash('success', 'Pagamento excluido. Conta/venda vinculada voltou a pendente.');
        $this->back();
    }

    private function periodoResumo(string $inicio, string $fim): string
    {
        $where = [];
        if ($inicio !== '') {
            $where[] = 'vencimento >= ?';
        }
        if ($fim !== '') {
            $where[] = 'vencimento <= ?';
        }
        return $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
    }

    private function periodoParams(string $inicio, string $fim): array
    {
        $params = [];
        if ($inicio !== '') {
            $params[] = $inicio;
        }
        if ($fim !== '') {
            $params[] = $fim;
        }
        return $params;
    }
}
