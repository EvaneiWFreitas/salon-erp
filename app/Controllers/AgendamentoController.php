<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;
use App\Services\AvailabilityService;
use App\Services\CommissionService;
use App\Services\WhatsAppService;

/**
 * Gestao completa da agenda: calendario, status, reagendamento e conclusao.
 */
class AgendamentoController extends Controller
{
    private const CORES = [
        'pendente' => '#f59e0b',
        'confirmado' => '#16a34a',
        'concluido' => '#7028D8',
        'cancelado' => '#dc2626',
        'faltou' => '#64748b',
    ];

    public function index(): void
    {
        $profissionais = Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome');
        $filtros = [
            'profissional_id' => (string) ($_GET['profissional_id'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
        ];

        $hoje = Database::fetchAll(
            "SELECT a.*, c.nome AS cliente_nome, c.whatsapp AS cliente_whatsapp,
                    s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.data = CURDATE()
              ORDER BY a.hora_inicio"
        );

        $this->view('admin/agendamentos/index', [
            'titulo' => 'Agenda',
            'profissionais' => $profissionais,
            'filtros' => $filtros,
            'hoje' => $hoje,
        ], 'admin');
    }

    public function eventos(): void
    {
        $inicio = substr((string) ($_GET['start'] ?? date('Y-m-01')), 0, 10);
        $fim = substr((string) ($_GET['end'] ?? date('Y-m-t')), 0, 10);
        $profissionalId = (int) ($_GET['profissional_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');

        $where = ['a.data BETWEEN ? AND ?'];
        $params = [$inicio, $fim];
        if ($profissionalId > 0) {
            $where[] = 'a.profissional_id = ?';
            $params[] = $profissionalId;
        }
        if ($status !== '') {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }

        $rows = Database::fetchAll(
            'SELECT a.*, c.nome AS cliente_nome, c.whatsapp AS cliente_whatsapp,
                    s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY a.data, a.hora_inicio',
            $params
        );

        $eventos = [];
        foreach ($rows as $row) {
            $eventos[] = [
                'id' => $row['id'],
                'title' => hora_br($row['hora_inicio']) . ' ' . $row['cliente_nome'] . ' - ' . $row['servico_nome'],
                'start' => $row['data'] . 'T' . $row['hora_inicio'],
                'end' => $row['data'] . 'T' . $row['hora_fim'],
                'color' => self::CORES[$row['status']] ?? '#7028D8',
                'url' => url('admin/agendamentos/' . $row['id']),
                'extendedProps' => [
                    'codigo' => $row['codigo'],
                    'cliente' => $row['cliente_nome'],
                    'whatsapp' => $row['cliente_whatsapp'],
                    'servico' => $row['servico_nome'],
                    'profissional' => $row['profissional_nome'],
                    'valor' => (float) $row['valor'],
                    'status' => $row['status'],
                ],
            ];
        }

        $this->json($eventos);
    }

    public function create(): void
    {
        $this->view('admin/agendamentos/form', [
            'titulo' => 'Novo Agendamento',
            'agendamento' => null,
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome'),
            'servicos' => Database::fetchAll('SELECT s.id, s.nome, s.preco, s.duracao_minutos, s.categoria_id FROM servicos s WHERE s.ativo = 1 ORDER BY s.nome'),
            'prefill' => [
                'data' => (string) ($_GET['data'] ?? date('Y-m-d')),
                'hora' => (string) ($_GET['hora'] ?? ''),
            ],
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'cliente_id' => 'required|numeric',
            'profissional_id' => 'required|numeric',
            'servico_id' => 'required|numeric',
            'data' => 'required|date',
            'hora_inicio' => 'required',
        ]);

        $cliente = Database::fetch('SELECT id FROM clientes WHERE id = ? AND ativo = 1', [(int) $data['cliente_id']]);
        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ? AND ativo = 1', [(int) $data['servico_id']]);
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ? AND ativo = 1', [(int) $data['profissional_id']]);

        if (!$cliente || !$servico || !$profissional) {
            flash('danger', 'Cliente, servico ou profissional invalido.');
            set_old($data);
            $this->back();
        }

        $vinculo = Database::fetch(
            'SELECT id FROM profissional_servicos WHERE profissional_id = ? AND servico_id = ?',
            [(int) $data['profissional_id'], (int) $data['servico_id']]
        );
        if (!$vinculo) {
            flash('danger', 'O profissional selecionado nao executa este servico.');
            set_old($data);
            $this->back();
        }

        $horaFim = AvailabilityService::horaFim($data['hora_inicio'], (int) $servico['duracao_minutos'], $data['data']);

        try {
            $id = Database::transaction(function () use ($data, $servico, $horaFim) {
                Database::fetch('SELECT id FROM profissionais WHERE id = ? FOR UPDATE', [(int) $data['profissional_id']]);
                if (AvailabilityService::hasConflict((int) $data['profissional_id'], $data['data'], $data['hora_inicio'], $horaFim)) {
                    throw new \RuntimeException('Ja existe agendamento ou bloqueio neste horario para o profissional.');
                }

                $id = Database::insert('agendamentos', [
                    'codigo' => $this->gerarCodigo(),
                    'cliente_id' => (int) $data['cliente_id'],
                    'profissional_id' => (int) $data['profissional_id'],
                    'servico_id' => (int) $data['servico_id'],
                    'data' => $data['data'],
                    'hora_inicio' => substr($data['hora_inicio'], 0, 5) . ':00',
                    'hora_fim' => $horaFim,
                    'status' => $data['status'],
                    'origem' => 'manual',
                    'valor' => (float) $servico['preco'],
                    'observacoes' => $data['observacoes'],
                    'criado_por' => Auth::id(),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $this->historico($id, 'criado', 'Agendamento criado manualmente pelo painel');
                return $id;
            });
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        Audit::log('criar', 'agendamentos', 'Agendamento #' . $id . ' criado manualmente');
        flash('success', 'Agendamento criado com sucesso.');
        $this->redirect('admin/agendamentos/' . $id);
    }

    public function edit(string $id): void
    {
        $agendamento = Database::fetch('SELECT * FROM agendamentos WHERE id = ?', [(int) $id]);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        $cliente = Database::fetch('SELECT id, codigo, nome, telefone, whatsapp FROM clientes WHERE id = ?', [(int) $agendamento['cliente_id']]);

        $this->view('admin/agendamentos/form', [
            'titulo' => 'Editar Agendamento',
            'agendamento' => $agendamento,
            'clienteAtual' => $cliente,
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome'),
            'servicos' => Database::fetchAll('SELECT s.id, s.nome, s.preco, s.duracao_minutos, s.categoria_id FROM servicos s WHERE s.ativo = 1 ORDER BY s.nome'),
            'prefill' => [
                'data' => $agendamento['data'],
                'hora' => hora_br($agendamento['hora_inicio']),
            ],
        ], 'admin');
    }

    public function update(string $id): void
    {
        $agendamento = Database::fetch('SELECT * FROM agendamentos WHERE id = ?', [(int) $id]);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'cliente_id' => 'required|numeric',
            'profissional_id' => 'required|numeric',
            'servico_id' => 'required|numeric',
            'data' => 'required|date',
            'hora_inicio' => 'required',
        ]);

        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ?', [(int) $data['servico_id']]);
        if (!$servico) {
            flash('danger', 'Servico invalido.');
            $this->back();
        }

        $horaFim = AvailabilityService::horaFim($data['hora_inicio'], (int) $servico['duracao_minutos'], $data['data']);

        try {
            Database::transaction(function () use ($id, $data, $servico, $horaFim) {
                Database::fetch('SELECT id FROM profissionais WHERE id = ? FOR UPDATE', [(int) $data['profissional_id']]);
                if (AvailabilityService::hasConflict((int) $data['profissional_id'], $data['data'], $data['hora_inicio'], $horaFim, (int) $id)) {
                    throw new \RuntimeException('Conflito de horario com outro agendamento ou bloqueio.');
                }

                Database::update('agendamentos', [
                    'cliente_id' => (int) $data['cliente_id'],
                    'profissional_id' => (int) $data['profissional_id'],
                    'servico_id' => (int) $data['servico_id'],
                    'data' => $data['data'],
                    'hora_inicio' => substr($data['hora_inicio'], 0, 5) . ':00',
                    'hora_fim' => $horaFim,
                    'status' => $data['status'],
                    'valor' => (float) $servico['preco'],
                    'observacoes' => $data['observacoes'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => (int) $id]);

                $this->historico((int) $id, 'reagendado', 'Agendamento atualizado para ' . date_br($data['data']) . ' as ' . $data['hora_inicio']);
            });
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $atualizado = $this->detalhe((int) $id);
        if ($atualizado) {
            WhatsAppService::notifyStatus($atualizado, 'alterado');
        }

        Audit::log('editar', 'agendamentos', 'Agendamento #' . $id . ' atualizado');
        flash('success', 'Agendamento atualizado com sucesso.');
        $this->redirect('admin/agendamentos/' . $id);
    }

    public function status(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        $acao = (string) Request::input('acao', '');
        $motivo = trim((string) Request::input('motivo', ''));
        $mapa = [
            'confirmar' => 'confirmado',
            'cancelar' => 'cancelado',
            'faltou' => 'faltou',
            'reabrir' => 'pendente',
        ];

        if (!isset($mapa[$acao])) {
            flash('danger', 'Acao invalida.');
            $this->back();
        }

        $novoStatus = $mapa[$acao];
        $permitidos = [
            'confirmar' => ['pendente'],
            'cancelar' => ['pendente', 'confirmado'],
            'faltou' => ['pendente', 'confirmado'],
            'reabrir' => ['cancelado', 'faltou'],
        ];

        if (!in_array($agendamento['status'], $permitidos[$acao] ?? [], true)) {
            flash('danger', 'Nao e possivel executar esta acao no status atual.');
            $this->back();
        }

        $dados = ['status' => $novoStatus, 'updated_at' => date('Y-m-d H:i:s')];
        if ($acao === 'cancelar') {
            $dados['motivo_cancelamento'] = $motivo ?: 'Cancelado pelo salao';
        }

        Database::update('agendamentos', $dados, 'id = :id', ['id' => (int) $id]);
        $this->historico((int) $id, $novoStatus, $motivo ?: ('Status alterado para ' . $novoStatus));

        if ($novoStatus === 'confirmado') {
            WhatsAppService::notifyStatus($agendamento, 'confirmado');
        } elseif ($novoStatus === 'cancelado') {
            WhatsAppService::notifyStatus($agendamento, 'cancelado', $motivo);
        }

        Audit::log($acao, 'agendamentos', 'Agendamento #' . $id . ' -> ' . $novoStatus);
        flash('success', 'Status do agendamento atualizado.');
        $this->back();
    }

    public function delete(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        Database::query('DELETE FROM agendamentos WHERE id = ?', [(int) $id]);

        Audit::log('excluir', 'agendamentos', 'Agendamento #' . $id . ' (' . $agendamento['codigo'] . ' - ' . $agendamento['cliente_nome'] . ') excluido');
        flash('success', 'Agendamento excluido com sucesso.');
        $this->back();
    }

    public function mover(string $id): void
    {
        $agendamento = Database::fetch('SELECT * FROM agendamentos WHERE id = ?', [(int) $id]);
        if (!$agendamento) {
            $this->json(['ok' => false, 'message' => 'Agendamento nao encontrado.'], 404);
        }
        if (!in_array($agendamento['status'], ['pendente', 'confirmado'], true)) {
            $this->json(['ok' => false, 'message' => 'Apenas agendamentos pendentes ou confirmados podem ser movidos.'], 422);
        }

        $data = substr((string) Request::input('data', ''), 0, 10);
        $hora = substr((string) Request::input('hora_inicio', ''), 0, 5);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !preg_match('/^\d{2}:\d{2}$/', $hora)) {
            $this->json(['ok' => false, 'message' => 'Data ou horario invalido.'], 422);
        }

        $duracao = max(5, (int) round((strtotime($agendamento['hora_fim']) - strtotime($agendamento['hora_inicio'])) / 60));
        $horaFim = AvailabilityService::horaFim($hora, $duracao, $data);

        if (AvailabilityService::hasConflict((int) $agendamento['profissional_id'], $data, $hora, $horaFim, (int) $id)) {
            $this->json(['ok' => false, 'message' => 'Ha conflito de horario neste periodo.'], 422);
        }

        Database::update('agendamentos', [
            'data' => $data,
            'hora_inicio' => $hora . ':00',
            'hora_fim' => $horaFim,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int) $id]);

        $this->historico((int) $id, 'reagendado', 'Movido no calendario para ' . date_br($data) . ' as ' . $hora);
        $detalhe = $this->detalhe((int) $id);
        if ($detalhe) {
            WhatsAppService::notifyStatus($detalhe, 'alterado');
        }
        Audit::log('reagendar', 'agendamentos', 'Agendamento #' . $id . ' movido no calendario');

        $this->json(['ok' => true, 'message' => 'Agendamento reagendado.']);
    }

    public function show(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        $historico = Database::fetchAll(
            'SELECT h.*, u.nome AS usuario_nome
               FROM historico_agendamentos h
               LEFT JOIN usuarios u ON u.id = h.usuario_id
              WHERE h.agendamento_id = ?
              ORDER BY h.created_at DESC',
            [(int) $id]
        );

        $atendimento = Database::fetch('SELECT * FROM atendimentos WHERE agendamento_id = ?', [(int) $id]);
        $produtos = $atendimento
            ? Database::fetchAll(
                'SELECT ap.*, pr.nome FROM atendimento_produtos ap
                   INNER JOIN produtos pr ON pr.id = ap.produto_id
                  WHERE ap.atendimento_id = ?',
                [(int) $atendimento['id']]
            )
            : [];

        $this->view('admin/agendamentos/show', [
            'titulo' => 'Agendamento ' . $agendamento['codigo'],
            'agendamento' => $agendamento,
            'historico' => $historico,
            'atendimento' => $atendimento,
            'produtos' => $produtos,
        ], 'admin');
    }

    public function formConcluir(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }
        if ($agendamento['status'] === 'concluido') {
            flash('warning', 'Este atendimento ja foi concluido.');
            $this->redirect('admin/agendamentos/' . $id);
        }
        if (!in_array($agendamento['status'], ['pendente', 'confirmado'], true)) {
            flash('danger', 'Nao e possivel concluir um agendamento cancelado ou com falta.');
            $this->redirect('admin/agendamentos/' . $id);
        }

        $this->view('admin/agendamentos/concluir', [
            'titulo' => 'Concluir Atendimento',
            'agendamento' => $agendamento,
            'produtos' => Database::fetchAll('SELECT id, nome, estoque, preco, custo FROM produtos WHERE ativo = 1 AND estoque > 0 ORDER BY nome'),
            'caixaAberto' => (bool) Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1"),
        ], 'admin');
    }

    public function concluir(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }
        if ($agendamento['status'] === 'concluido' || Database::fetch('SELECT id FROM atendimentos WHERE agendamento_id = ?', [(int) $id])) {
            flash('warning', 'Este atendimento ja foi concluido.');
            $this->redirect('admin/agendamentos/' . $id);
        }
        if (!in_array($agendamento['status'], ['pendente', 'confirmado'], true)) {
            flash('danger', 'Status invalido para conclusao.');
            $this->redirect('admin/agendamentos/' . $id);
        }

        $valorServicos = (float) str_replace(',', '.', (string) Request::input('valor_servicos', (string) $agendamento['valor']));
        $desconto = (float) str_replace(',', '.', (string) Request::input('desconto', '0'));
        $observacoes = trim((string) Request::input('observacoes', ''));
        $formaPagamento = (string) Request::input('forma_pagamento', 'dinheiro');
        $receberAgora = Request::input('receber_agora') === '1';
        $usuarioId = Auth::id();

        $total = max(0, $valorServicos - $desconto);

        $produtosUtilizados = [];
        $produtoIds = (array) Request::input('produto_id', []);
        $quantidades = (array) Request::input('produto_qtd', []);
        foreach ($produtoIds as $index => $produtoId) {
            $produtoId = (int) $produtoId;
            $qtd = (int) ($quantidades[$index] ?? 0);
            if ($produtoId > 0 && $qtd > 0) {
                $produto = Database::fetch('SELECT * FROM produtos WHERE id = ? AND ativo = 1', [$produtoId]);
                if (!$produto) {
                    flash('danger', 'Produto invalido selecionado.');
                    $this->back();
                }
                if ((int) $produto['estoque'] < $qtd) {
                    flash('danger', 'Estoque insuficiente para o produto ' . $produto['nome'] . '.');
                    $this->back();
                }
                $produtosUtilizados[] = ['produto' => $produto, 'quantidade' => $qtd];
            }
        }

        try {
            $atendimentoId = Database::transaction(function () use ($id, $agendamento, $valorServicos, $desconto, $total, $observacoes, $formaPagamento, $receberAgora, $usuarioId, $produtosUtilizados) {
                Database::fetch('SELECT id FROM agendamentos WHERE id = ? FOR UPDATE', [(int) $id]);

                $atendimentoId = Database::insert('atendimentos', [
                    'agendamento_id' => (int) $id,
                    'cliente_id' => (int) $agendamento['cliente_id'],
                    'profissional_id' => (int) $agendamento['profissional_id'],
                    'data' => $agendamento['data'] . ' ' . $agendamento['hora_inicio'],
                    'valor_servicos' => $valorServicos,
                    'valor_produtos' => 0,
                    'desconto' => $desconto,
                    'total' => $total,
                    'observacoes' => $observacoes ?: null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                foreach ($produtosUtilizados as $item) {
                    $produto = $item['produto'];
                    $qtd = $item['quantidade'];
                    Database::insert('atendimento_produtos', [
                        'atendimento_id' => $atendimentoId,
                        'produto_id' => (int) $produto['id'],
                        'quantidade' => $qtd,
                        'custo_unitario' => (float) $produto['custo'],
                    ]);
                    Database::update('produtos', ['estoque' => (int) $produto['estoque'] - $qtd], 'id = :id', ['id' => (int) $produto['id']]);
                    Database::insert('movimentacoes_estoque', [
                        'produto_id' => (int) $produto['id'],
                        'tipo' => 'consumo',
                        'quantidade' => $qtd,
                        'custo_unitario' => (float) $produto['custo'],
                        'motivo' => 'Produto utilizado no atendimento #' . $atendimentoId,
                        'referencia_tipo' => 'atendimento',
                        'referencia_id' => $atendimentoId,
                        'usuario_id' => $usuarioId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                $contaId = Database::insert('contas_receber', [
                    'cliente_id' => (int) $agendamento['cliente_id'],
                    'atendimento_id' => $atendimentoId,
                    'descricao' => 'Atendimento ' . $agendamento['codigo'] . ' - ' . $agendamento['servico_nome'],
                    'valor' => $total,
                    'vencimento' => date('Y-m-d'),
                    'status' => 'pendente',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                if ($receberAgora && $total > 0) {
                    Database::insert('pagamentos', [
                        'atendimento_id' => $atendimentoId,
                        'conta_receber_id' => $contaId,
                        'valor' => $total,
                        'forma_pagamento' => $formaPagamento,
                        'data' => date('Y-m-d H:i:s'),
                        'usuario_id' => $usuarioId,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    Database::update('contas_receber', [
                        'status' => 'paga',
                        'pago_em' => date('Y-m-d H:i:s'),
                    ], 'id = :id', ['id' => $contaId]);

                    $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
                    if ($caixa) {
                        Database::insert('caixa_movimentos', [
                            'caixa_id' => (int) $caixa['id'],
                            'tipo' => 'entrada',
                            'descricao' => 'Atendimento ' . $agendamento['codigo'] . ' - ' . $agendamento['cliente_nome'],
                            'valor' => $total,
                            'forma_pagamento' => $formaPagamento,
                            'referencia_tipo' => 'atendimento',
                            'referencia_id' => $atendimentoId,
                            'usuario_id' => $usuarioId,
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }

                Database::update('agendamentos', [
                    'status' => 'concluido',
                    'updated_at' => date('Y-m-d H:i:s'),
                ], 'id = :id', ['id' => (int) $id]);

                $this->historico((int) $id, 'concluido', 'Atendimento concluido. Total ' . money($total));

                CommissionService::forAtendimento($atendimentoId);

                // Programa de fidelidade
                $taxa = (float) setting('fidelidade_pontos_por_real', 1);
                $pontos = (int) floor($total * $taxa);
                if ($pontos > 0) {
                    Database::update('clientes', [
                        'pontos_fidelidade' => (int) Database::fetchColumn('SELECT pontos_fidelidade FROM clientes WHERE id = ?', [(int) $agendamento['cliente_id']]) + $pontos,
                    ], 'id = :id', ['id' => (int) $agendamento['cliente_id']]);
                    Database::insert('fidelidade', [
                        'cliente_id' => (int) $agendamento['cliente_id'],
                        'pontos' => $pontos,
                        'tipo' => 'credito',
                        'descricao' => 'Pontos do atendimento ' . $agendamento['codigo'],
                        'data' => date('Y-m-d H:i:s'),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                return $atendimentoId;
            });
        } catch (\Throwable $e) {
            flash('danger', 'Nao foi possivel concluir: ' . $e->getMessage());
            $this->back();
        }

        Audit::log('concluir', 'agendamentos', 'Agendamento #' . $id . ' concluido. Atendimento #' . $atendimentoId);
        flash('success', 'Atendimento concluido e lancado no financeiro.');
        $this->redirect('admin/agendamentos/' . $id);
    }

    public function lembrete(string $id): void
    {
        $agendamento = $this->detalhe((int) $id);
        if (!$agendamento) {
            flash('danger', 'Agendamento nao encontrado.');
            $this->redirect('admin/agendamentos');
        }

        $resultado = WhatsAppService::notifyReminder($agendamento);
        flash($resultado['ok'] ? 'success' : 'warning', $resultado['message']);
        $this->back();
    }

    private function dadosFormulario(): array
    {
        return [
            'cliente_id' => (int) Request::input('cliente_id', 0),
            'profissional_id' => (int) Request::input('profissional_id', 0),
            'servico_id' => (int) Request::input('servico_id', 0),
            'data' => (string) Request::input('data', ''),
            'hora_inicio' => substr((string) Request::input('hora_inicio', ''), 0, 5),
            'status' => in_array(Request::input('status'), ['pendente', 'confirmado'], true) ? (string) Request::input('status') : 'confirmado',
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
        ];
    }

    private function detalhe(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
                    c.email AS cliente_email, s.nome AS servico_nome, s.duracao_minutos, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.id = ?',
            [$id]
        );
    }

    private function historico(int $agendamentoId, string $acao, string $detalhes): void
    {
        Database::insert('historico_agendamentos', [
            'agendamento_id' => $agendamentoId,
            'usuario_id' => Auth::id(),
            'acao' => $acao,
            'detalhes' => $detalhes,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function gerarCodigo(): string
    {
        do {
            $codigo = 'AG' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        } while (Database::fetch('SELECT id FROM agendamentos WHERE codigo = ?', [$codigo]));
        return $codigo;
    }
}
