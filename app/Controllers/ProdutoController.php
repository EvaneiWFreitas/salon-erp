<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\CommissionService;

/**
 * Produtos, estoque, movimentacoes e vendas (PDV).
 */
class ProdutoController extends Controller
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $categoriaId = (int) ($_GET['categoria_id'] ?? 0);
        $baixo = (string) ($_GET['baixo'] ?? '');

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.nome LIKE ? OR p.codigo_barras LIKE ? OR p.marca LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($categoriaId > 0) {
            $where[] = 'p.categoria_id = ?';
            $params[] = $categoriaId;
        }
        if ($baixo === '1') {
            $where[] = 'p.estoque <= p.estoque_minimo';
        }

        $sql = 'SELECT p.*, c.nome AS categoria_nome, f.nome_fantasia AS fornecedor_nome
                  FROM produtos p
                  LEFT JOIN categorias_produtos c ON c.id = p.categoria_id
                  LEFT JOIN fornecedores f ON f.id = p.fornecedor_id';
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.nome';

        $this->view('admin/produtos/index', [
            'titulo' => 'Produtos e Estoque',
            'produtos' => Database::fetchAll($sql, $params),
            'categorias' => Database::fetchAll('SELECT * FROM categorias_produtos ORDER BY nome'),
            'filtros' => ['q' => $q, 'categoria_id' => $categoriaId, 'baixo' => $baixo],
            'totalBaixo' => (int) Database::fetchColumn('SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND estoque <= estoque_minimo'),
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/produtos/form', [
            'titulo' => 'Novo Produto',
            'produto' => null,
            'categorias' => Database::fetchAll('SELECT * FROM categorias_produtos ORDER BY nome'),
            'fornecedores' => Database::fetchAll('SELECT id, razao_social, nome_fantasia FROM fornecedores WHERE ativo = 1 ORDER BY razao_social'),
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:2|max:150',
            'preco' => 'required|numeric',
            'custo' => 'nullable|numeric',
            'estoque' => 'required|numeric',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $data['foto'] = upload_file($foto, 'produtos');
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $id = Database::insert('produtos', $data);

        if ((int) $data['estoque'] > 0) {
            Database::insert('movimentacoes_estoque', [
                'produto_id' => $id,
                'tipo' => 'entrada',
                'quantidade' => (int) $data['estoque'],
                'custo_unitario' => (float) $data['custo'],
                'motivo' => 'Estoque inicial do cadastro',
                'referencia_tipo' => 'cadastro',
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        Audit::log('criar', 'produtos', 'Produto #' . $id . ' - ' . $data['nome']);
        flash('success', 'Produto cadastrado com sucesso.');
        $this->redirect('admin/produtos');
    }

    public function edit(string $id): void
    {
        $produto = Database::fetch('SELECT * FROM produtos WHERE id = ?', [(int) $id]);
        if (!$produto) {
            flash('danger', 'Produto nao encontrado.');
            $this->redirect('admin/produtos');
        }

        $this->view('admin/produtos/form', [
            'titulo' => 'Editar Produto',
            'produto' => $produto,
            'categorias' => Database::fetchAll('SELECT * FROM categorias_produtos ORDER BY nome'),
            'fornecedores' => Database::fetchAll('SELECT id, razao_social, nome_fantasia FROM fornecedores WHERE ativo = 1 ORDER BY razao_social'),
        ], 'admin');
    }

    public function update(string $id): void
    {
        $produto = Database::fetch('SELECT * FROM produtos WHERE id = ?', [(int) $id]);
        if (!$produto) {
            flash('danger', 'Produto nao encontrado.');
            $this->redirect('admin/produtos');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:2|max:150',
            'preco' => 'required|numeric',
            'estoque' => 'required|numeric',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $novaFoto = upload_file($foto, 'produtos');
                if ($novaFoto) {
                    delete_upload($produto['foto']);
                    $data['foto'] = $novaFoto;
                }
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        Database::update('produtos', $data, 'id = :id', ['id' => (int) $id]);

        Audit::log('editar', 'produtos', 'Produto #' . $id . ' atualizado');
        flash('success', 'Produto atualizado com sucesso.');
        $this->redirect('admin/produtos');
    }

    public function delete(string $id): void
    {
        Database::update('produtos', ['ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'produtos', 'Produto #' . $id . ' desativado');
        flash('success', 'Produto desativado.');
        $this->redirect('admin/produtos');
    }

    public function movimentacoes(string $id): void
    {
        $produto = Database::fetch('SELECT * FROM produtos WHERE id = ?', [(int) $id]);
        if (!$produto) {
            flash('danger', 'Produto nao encontrado.');
            $this->redirect('admin/produtos');
        }

        $movimentacoes = Database::fetchAll(
            'SELECT m.*, u.nome AS usuario_nome
               FROM movimentacoes_estoque m
               LEFT JOIN usuarios u ON u.id = m.usuario_id
              WHERE m.produto_id = ?
              ORDER BY m.created_at DESC LIMIT 200',
            [(int) $id]
        );

        $this->view('admin/produtos/movimentacoes', [
            'titulo' => 'Movimentacoes - ' . $produto['nome'],
            'produto' => $produto,
            'movimentacoes' => $movimentacoes,
        ], 'admin');
    }

    public function movimentar(string $id): void
    {
        $produto = Database::fetch('SELECT * FROM produtos WHERE id = ?', [(int) $id]);
        if (!$produto) {
            flash('danger', 'Produto nao encontrado.');
            $this->redirect('admin/produtos');
        }

        $tipo = (string) Request::input('tipo', 'entrada');
        $quantidade = (int) Request::input('quantidade', 0);
        $custo = (float) str_replace(',', '.', (string) Request::input('custo_unitario', (string) $produto['custo']));
        $motivo = trim((string) Request::input('motivo', ''));

        if (!in_array($tipo, ['entrada', 'saida', 'ajuste', 'consumo'], true) || $quantidade <= 0) {
            flash('danger', 'Informe um tipo de movimentacao e uma quantidade valida.');
            $this->back();
        }

        $estoqueAtual = (int) $produto['estoque'];
        if (in_array($tipo, ['saida', 'consumo'], true) && $quantidade > $estoqueAtual) {
            flash('danger', 'Estoque insuficiente. Saldo atual: ' . $estoqueAtual);
            $this->back();
        }

        $novoEstoque = match ($tipo) {
            'entrada' => $estoqueAtual + $quantidade,
            'saida', 'consumo' => $estoqueAtual - $quantidade,
            'ajuste' => $quantidade,
        };

        Database::transaction(function () use ($id, $tipo, $quantidade, $custo, $motivo, $novoEstoque) {
            Database::update('produtos', ['estoque' => $novoEstoque, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
            Database::insert('movimentacoes_estoque', [
                'produto_id' => (int) $id,
                'tipo' => $tipo,
                'quantidade' => $quantidade,
                'custo_unitario' => $custo,
                'motivo' => $motivo ?: 'Movimentacao manual de estoque',
                'referencia_tipo' => 'manual',
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        Audit::log('movimentar', 'produtos', 'Produto #' . $id . ' ' . $tipo . ' de ' . $quantidade . ' unidade(s)');
        flash('success', 'Estoque atualizado. Novo saldo: ' . $novoEstoque . ' unidade(s).');
        $this->redirect('admin/produtos/' . $id . '/movimentacoes');
    }

    public function atualizarMovimentacao(string $id, string $movId): void
    {
        $mov = $this->buscarMovimentacao((int) $id, (int) $movId);
        if (!$mov) {
            flash('danger', 'Movimentacao nao encontrada.');
            $this->redirect('admin/produtos');
        }

        $tipo = (string) Request::input('tipo', $mov['tipo']);
        $quantidade = (int) Request::input('quantidade', 0);
        $custo = (float) str_replace(',', '.', (string) Request::input('custo_unitario', '0'));
        $motivo = trim((string) Request::input('motivo', ''));

        if (!in_array($tipo, ['entrada', 'saida', 'ajuste', 'consumo'], true) || $quantidade <= 0) {
            flash('danger', 'Informe um tipo de movimentacao e uma quantidade valida.');
            $this->back();
        }

        try {
            Database::transaction(function () use ($id, $mov, $tipo, $quantidade, $custo, $motivo) {
                $base = $this->estoqueBase((int) $id);
                Database::update('movimentacoes_estoque', [
                    'tipo' => $tipo,
                    'quantidade' => $quantidade,
                    'custo_unitario' => $custo,
                    'motivo' => $motivo !== '' ? $motivo : $mov['motivo'],
                ], 'id = :id', ['id' => (int) $mov['id']]);

                $this->aplicarSaldoRecalculado((int) $id, $base);
            });
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            $this->back();
        }

        Audit::log('editar', 'produtos', 'Movimentacao #' . $movId . ' do produto #' . $id . ' editada');
        flash('success', 'Movimentacao atualizada e estoque recalculado.');
        $this->redirect('admin/produtos/' . $id . '/movimentacoes');
    }

    public function excluirMovimentacao(string $id, string $movId): void
    {
        $mov = $this->buscarMovimentacao((int) $id, (int) $movId);
        if (!$mov) {
            flash('danger', 'Movimentacao nao encontrada.');
            $this->redirect('admin/produtos');
        }

        try {
            Database::transaction(function () use ($id, $mov) {
                $base = $this->estoqueBase((int) $id);
                Database::delete('movimentacoes_estoque', 'id = ?', [(int) $mov['id']]);

                $this->aplicarSaldoRecalculado((int) $id, $base);
            });
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            $this->back();
        }

        Audit::log('excluir', 'produtos', 'Movimentacao #' . $movId . ' do produto #' . $id . ' excluida');
        flash('success', 'Movimentacao excluida e estoque recalculado.');
        $this->redirect('admin/produtos/' . $id . '/movimentacoes');
    }

    private function buscarMovimentacao(int $produtoId, int $movId): ?array
    {
        if (!Database::fetch('SELECT id FROM produtos WHERE id = ?', [$produtoId])) {
            return null;
        }
        return Database::fetch(
            'SELECT * FROM movimentacoes_estoque WHERE id = ? AND produto_id = ?',
            [$movId, $produtoId]
        );
    }

    /**
     * Diferenca entre o estoque atual e o saldo reconstruido pelo historico de movimentacoes.
     * Absorve eventuais cargas iniciais que nao geraram movimentacao.
     */
    private function estoqueBase(int $produtoId): int
    {
        $atual = (int) Database::fetchColumn('SELECT estoque FROM produtos WHERE id = ? FOR UPDATE', [$produtoId]);
        return $atual - $this->replayEstoque($produtoId);
    }

    private function replayEstoque(int $produtoId): int
    {
        $saldo = 0;
        $movs = Database::fetchAll(
            'SELECT tipo, quantidade FROM movimentacoes_estoque WHERE produto_id = ? ORDER BY created_at, id',
            [$produtoId]
        );
        foreach ($movs as $m) {
            $q = (int) $m['quantidade'];
            $saldo = match ($m['tipo']) {
                'entrada' => $saldo + $q,
                'saida', 'consumo' => $saldo - $q,
                'ajuste' => $q,
                default => $saldo,
            };
        }
        return $saldo;
    }

    private function aplicarSaldoRecalculado(int $produtoId, int $base): void
    {
        $novoSaldo = $base + $this->replayEstoque($produtoId);
        if ($novoSaldo < 0) {
            throw new \RuntimeException('A operacao deixaria o estoque negativo (saldo resultante: ' . $novoSaldo . '). Ajuste a quantidade ou registre uma entrada antes.');
        }
        Database::update('produtos', [
            'estoque' => $novoSaldo,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => $produtoId]);
    }

    public function storeCategoria(): void
    {
        $nome = trim((string) Request::input('nome', ''));
        if (mb_strlen($nome) < 2) {
            flash('danger', 'Informe o nome da categoria.');
            $this->back();
        }
        if (Database::fetch('SELECT id FROM categorias_produtos WHERE nome = ?', [$nome])) {
            flash('warning', 'Ja existe uma categoria com esse nome.');
            $this->back();
        }

        Database::insert('categorias_produtos', [
            'nome' => $nome,
            'ativo' => 1,
        ]);

        Audit::log('criar', 'produtos', 'Categoria de produto criada: ' . $nome);
        flash('success', 'Categoria cadastrada.');
        $this->redirect('admin/produtos');
    }

    public function updateCategoria(string $id): void
    {
        $nome = trim((string) Request::input('nome', ''));
        if (mb_strlen($nome) < 2) {
            flash('danger', 'Informe o nome da categoria.');
            $this->back();
        }
        $duplicada = Database::fetch('SELECT id FROM categorias_produtos WHERE nome = ? AND id <> ?', [$nome, (int) $id]);
        if ($duplicada) {
            flash('warning', 'Ja existe uma categoria com esse nome.');
            $this->back();
        }

        Database::update('categorias_produtos', ['nome' => $nome], 'id = :id', ['id' => (int) $id]);
        Audit::log('editar', 'produtos', 'Categoria de produto #' . $id . ' atualizada');
        flash('success', 'Categoria atualizada.');
        $this->redirect('admin/produtos');
    }

    public function deleteCategoria(string $id): void
    {
        Database::delete('categorias_produtos', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'produtos', 'Categoria de produto #' . $id . ' excluida');
        flash('success', 'Categoria excluida. Os produtos ficaram sem categoria.');
        $this->redirect('admin/produtos');
    }

    public function vendas(): void
    {
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));
        $vendas = Database::fetchAll(
            'SELECT v.*, c.nome AS cliente_nome, p.nome AS profissional_nome, cp.codigo AS cupom_codigo,
                    (SELECT COUNT(*) FROM itens_venda iv WHERE iv.venda_id = v.id) AS total_itens
               FROM vendas v
               LEFT JOIN clientes c ON c.id = v.cliente_id
               LEFT JOIN profissionais p ON p.id = v.profissional_id
               LEFT JOIN cupons cp ON cp.id = v.cupom_id
              WHERE DATE(v.data) BETWEEN ? AND ?
              ORDER BY v.data DESC',
            [$inicio, $fim]
        );

        $total = 0.0;
        foreach ($vendas as $venda) {
            if ($venda['status'] !== 'cancelada') {
                $total += (float) $venda['total'];
            }
        }

        $this->view('admin/produtos/vendas', [
            'titulo' => 'Vendas de Produtos',
            'vendas' => $vendas,
            'inicio' => $inicio,
            'fim' => $fim,
            'total' => $total,
        ], 'admin');
    }

    public function novaVenda(): void
    {
        $this->view('admin/produtos/venda_form', [
            'titulo' => 'Nova Venda',
            'produtos' => Database::fetchAll('SELECT id, nome, preco, estoque, codigo_barras FROM produtos WHERE ativo = 1 ORDER BY nome'),
            'clientes' => Database::fetchAll('SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome'),
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome'),
        ], 'admin');
    }

    public function storeVenda(): void
    {
        $clienteId = (int) Request::input('cliente_id', 0) ?: null;
        $profissionalId = (int) Request::input('profissional_id', 0) ?: null;
        $forma = (string) Request::input('forma_pagamento', 'dinheiro');
        $status = Request::input('status') === 'pendente' ? 'pendente' : 'paga';
        $desconto = (float) str_replace(',', '.', (string) Request::input('desconto', '0'));
        $cupomCodigo = strtoupper(trim((string) Request::input('cupom', '')));
        $cupomId = null;
        $observacoes = trim((string) Request::input('observacoes', '')) ?: null;

        $produtoIds = (array) Request::input('produto_id', []);
        $quantidades = (array) Request::input('quantidade', []);
        $itens = [];

        foreach ($produtoIds as $index => $produtoId) {
            $produtoId = (int) $produtoId;
            $qtd = (int) ($quantidades[$index] ?? 0);
            if ($produtoId <= 0 || $qtd <= 0) {
                continue;
            }
            $produto = Database::fetch('SELECT * FROM produtos WHERE id = ? AND ativo = 1', [$produtoId]);
            if (!$produto) {
                continue;
            }
            if ($qtd > (int) $produto['estoque']) {
                flash('danger', 'Estoque insuficiente para ' . $produto['nome'] . ' (disponivel: ' . $produto['estoque'] . ').');
                $this->back();
            }
            $itens[] = ['produto' => $produto, 'quantidade' => $qtd, 'preco' => (float) $produto['preco']];
        }

        if ($itens === []) {
            flash('danger', 'Adicione pelo menos um produto a venda.');
            $this->back();
        }

        $subtotal = 0.0;
        foreach ($itens as $item) {
            $subtotal += $item['preco'] * $item['quantidade'];
        }

        if ($cupomCodigo !== '') {
            $cupom = Database::fetch('SELECT * FROM cupons WHERE codigo = ?', [$cupomCodigo]);
            if (!$cupom || !(int) $cupom['ativo']) {
                flash('danger', 'Cupom invalido ou inativo.');
                $this->back();
            }
            if (!empty($cupom['validade']) && (string) $cupom['validade'] < date('Y-m-d')) {
                flash('danger', 'O cupom ' . $cupomCodigo . ' esta expirado.');
                $this->back();
            }
            if ((int) $cupom['uso_maximo'] > 0 && (int) $cupom['usos'] >= (int) $cupom['uso_maximo']) {
                flash('danger', 'O cupom ' . $cupomCodigo . ' atingiu o limite de usos.');
                $this->back();
            }
            $desconto = $cupom['tipo'] === 'percentual'
                ? round($subtotal * (float) $cupom['valor'] / 100, 2)
                : (float) $cupom['valor'];
            $desconto = min($desconto, $subtotal);
            $cupomId = (int) $cupom['id'];
        }

        $desconto = min(max(0.0, $desconto), $subtotal);
        $total = max(0, $subtotal - $desconto);

        try {
            $vendaId = Database::transaction(function () use ($itens, $subtotal, $desconto, $total, $clienteId, $profissionalId, $forma, $status, $observacoes, $cupomId) {
                $vendaId = Database::insert('vendas', [
                    'cliente_id' => $clienteId,
                    'profissional_id' => $profissionalId,
                    'usuario_id' => Auth::id(),
                    'cupom_id' => $cupomId,
                    'data' => date('Y-m-d H:i:s'),
                    'subtotal' => $subtotal,
                    'desconto' => $desconto,
                    'total' => $total,
                    'forma_pagamento' => $forma,
                    'status' => $status,
                    'observacoes' => $observacoes,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                if ($cupomId !== null) {
                    Database::query('UPDATE cupons SET usos = usos + 1 WHERE id = ?', [$cupomId]);
                }

                foreach ($itens as $item) {
                    $produto = $item['produto'];
                    $qtd = $item['quantidade'];
                    Database::insert('itens_venda', [
                        'venda_id' => $vendaId,
                        'produto_id' => (int) $produto['id'],
                        'quantidade' => $qtd,
                        'preco_unitario' => $item['preco'],
                        'total' => $item['preco'] * $qtd,
                    ]);
                    Database::update('produtos', ['estoque' => (int) $produto['estoque'] - $qtd], 'id = :id', ['id' => (int) $produto['id']]);
                    Database::insert('movimentacoes_estoque', [
                        'produto_id' => (int) $produto['id'],
                        'tipo' => 'saida',
                        'quantidade' => $qtd,
                        'custo_unitario' => (float) $produto['custo'],
                        'motivo' => 'Venda #' . $vendaId,
                        'referencia_tipo' => 'venda',
                        'referencia_id' => $vendaId,
                        'usuario_id' => Auth::id(),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                if ($status === 'paga') {
                    Database::insert('pagamentos', [
                        'venda_id' => $vendaId,
                        'valor' => $total,
                        'forma_pagamento' => $forma,
                        'data' => date('Y-m-d H:i:s'),
                        'usuario_id' => Auth::id(),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $caixa = Database::fetch("SELECT id FROM caixa WHERE status = 'aberto' ORDER BY id DESC LIMIT 1");
                    if ($caixa) {
                        Database::insert('caixa_movimentos', [
                            'caixa_id' => (int) $caixa['id'],
                            'tipo' => 'entrada',
                            'descricao' => 'Venda de produtos #' . $vendaId,
                            'valor' => $total,
                            'forma_pagamento' => $forma,
                            'referencia_tipo' => 'venda',
                            'referencia_id' => $vendaId,
                            'usuario_id' => Auth::id(),
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                } else {
                    Database::insert('contas_receber', [
                        'cliente_id' => $clienteId,
                        'venda_id' => $vendaId,
                        'descricao' => 'Venda de produtos #' . $vendaId,
                        'valor' => $total,
                        'vencimento' => date('Y-m-d'),
                        'status' => 'pendente',
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                CommissionService::forVenda($vendaId);
                return $vendaId;
            });
        } catch (\Throwable $e) {
            flash('danger', 'Falha ao registrar venda: ' . $e->getMessage());
            $this->back();
        }

        Audit::log('venda', 'produtos', 'Venda #' . $vendaId . ' registrada no valor de ' . money($total));
        flash('success', 'Venda registrada com sucesso.');
        $this->redirect('admin/produtos/vendas/' . $vendaId);
    }

    public function cancelarVenda(string $id): void
    {
        $vendaId = (int) $id;
        $venda = Database::fetch('SELECT * FROM vendas WHERE id = ?', [$vendaId]);
        if (!$venda) {
            flash('danger', 'Venda nao encontrada.');
            $this->redirect('admin/produtos/vendas');
        }
        if (($venda['status'] ?? '') === 'cancelada') {
            flash('warning', 'Esta venda ja esta cancelada.');
            $this->redirect('admin/produtos/vendas/' . $vendaId);
        }

        $comissaoPaga = Database::fetch("SELECT id FROM comissoes WHERE venda_id = ? AND status = 'paga'", [$vendaId]);
        if ($comissaoPaga) {
            flash('danger', 'Nao e possivel cancelar: a comissao desta venda ja foi paga. Estorne a comissao antes.');
            $this->redirect('admin/produtos/vendas/' . $vendaId);
        }

        $itens = Database::fetchAll(
            'SELECT iv.*, p.estoque, p.custo
               FROM itens_venda iv
               INNER JOIN produtos p ON p.id = iv.produto_id
              WHERE iv.venda_id = ?',
            [$vendaId]
        );

        try {
            Database::transaction(function () use ($vendaId, $venda, $itens) {
                foreach ($itens as $item) {
                    Database::update('produtos', ['estoque' => (int) $item['estoque'] + (int) $item['quantidade']], 'id = :id', ['id' => (int) $item['produto_id']]);
                    Database::insert('movimentacoes_estoque', [
                        'produto_id' => (int) $item['produto_id'],
                        'tipo' => 'entrada',
                        'quantidade' => (int) $item['quantidade'],
                        'custo_unitario' => (float) $item['custo'],
                        'motivo' => 'Estorno da venda #' . $vendaId,
                        'referencia_tipo' => 'venda',
                        'referencia_id' => $vendaId,
                        'usuario_id' => Auth::id(),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }

                Database::delete('pagamentos', 'venda_id = ?', [$vendaId]);
                Database::delete('caixa_movimentos', "referencia_tipo = 'venda' AND referencia_id = ?", [$vendaId]);
                Database::delete('contas_receber', 'venda_id = ?', [$vendaId]);
                Database::delete('comissoes', 'venda_id = ?', [$vendaId]);

                if (!empty($venda['cupom_id'])) {
                    Database::query('UPDATE cupons SET usos = GREATEST(0, usos - 1) WHERE id = ?', [(int) $venda['cupom_id']]);
                }

                Database::update('vendas', ['status' => 'cancelada'], 'id = :id', ['id' => $vendaId]);
            });
        } catch (\Throwable $e) {
            flash('danger', 'Falha ao cancelar venda: ' . $e->getMessage());
            $this->redirect('admin/produtos/vendas/' . $vendaId);
        }

        Audit::log('cancelar', 'produtos', 'Venda #' . $vendaId . ' cancelada; estoque estornado');
        flash('success', 'Venda cancelada, estoque estornado e lancamentos financeiros removidos.');
        $this->redirect('admin/produtos/vendas/' . $vendaId);
    }

    public function showVenda(string $id): void
    {
        $venda = Database::fetch(
            'SELECT v.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, p.nome AS profissional_nome,
                    u.nome AS usuario_nome, cp.codigo AS cupom_codigo
               FROM vendas v
               LEFT JOIN clientes c ON c.id = v.cliente_id
               LEFT JOIN profissionais p ON p.id = v.profissional_id
               LEFT JOIN usuarios u ON u.id = v.usuario_id
               LEFT JOIN cupons cp ON cp.id = v.cupom_id
              WHERE v.id = ?',
            [(int) $id]
        );
        if (!$venda) {
            flash('danger', 'Venda nao encontrada.');
            $this->redirect('admin/produtos/vendas');
        }

        $itens = Database::fetchAll(
            'SELECT iv.*, pr.nome FROM itens_venda iv INNER JOIN produtos pr ON pr.id = iv.produto_id WHERE iv.venda_id = ?',
            [(int) $id]
        );

        $this->view('admin/produtos/venda_show', [
            'titulo' => 'Venda #' . $id,
            'venda' => $venda,
            'itens' => $itens,
        ], 'admin');
    }

    private function dadosFormulario(): array
    {
        return [
            'codigo_barras' => trim((string) Request::input('codigo_barras', '')) ?: null,
            'nome' => trim((string) Request::input('nome', '')),
            'descricao' => trim((string) Request::input('descricao', '')) ?: null,
            'categoria_id' => (int) Request::input('categoria_id', 0) ?: null,
            'marca' => trim((string) Request::input('marca', '')) ?: null,
            'fornecedor_id' => (int) Request::input('fornecedor_id', 0) ?: null,
            'custo' => (float) str_replace(',', '.', (string) Request::input('custo', '0')),
            'preco' => (float) str_replace(',', '.', (string) Request::input('preco', '0')),
            'estoque' => (int) Request::input('estoque', 0),
            'estoque_minimo' => (int) Request::input('estoque_minimo', 0),
            'validade' => Request::input('validade') ?: null,
            'lote' => trim((string) Request::input('lote', '')) ?: null,
            'localizacao' => trim((string) Request::input('localizacao', '')) ?: null,
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
        ];
    }
}
