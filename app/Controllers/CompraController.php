<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Compras de fornecedores e entrada de mercadoria no estoque.
 */
class CompraController extends Controller
{
    public function index(): void
    {
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));
        $status = (string) ($_GET['status'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));

        $where = ['c.data BETWEEN ? AND ?'];
        $params = [$inicio, $fim];

        if (in_array($status, ['pendente', 'recebida', 'cancelada'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(f.razao_social LIKE ? OR f.nome_fantasia LIKE ? OR c.observacoes LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }

        $compras = Database::fetchAll(
            'SELECT c.*, f.razao_social, f.nome_fantasia, u.nome AS usuario_nome,
                    (SELECT COUNT(*) FROM itens_compra ic WHERE ic.compra_id = c.id) AS total_itens
               FROM compras c
               LEFT JOIN fornecedores f ON f.id = c.fornecedor_id
               LEFT JOIN usuarios u ON u.id = c.usuario_id
              WHERE ' . implode(' AND ', $where) . '
              ORDER BY c.data DESC, c.id DESC',
            $params
        );

        $resumo = ['total' => 0.0, 'pendentes' => 0, 'recebidas' => 0];
        foreach ($compras as $compra) {
            $resumo['total'] += (float) $compra['total'];
            if ($compra['status'] === 'pendente') {
                $resumo['pendentes']++;
            } elseif ($compra['status'] === 'recebida') {
                $resumo['recebidas']++;
            }
        }

        $this->view('admin/compras/index', [
            'titulo' => 'Compras de Fornecedores',
            'compras' => $compras,
            'resumo' => $resumo,
            'inicio' => $inicio,
            'fim' => $fim,
            'filtros' => ['status' => $status, 'q' => $q],
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/compras/form', [
            'titulo' => 'Nova Compra',
            'fornecedores' => Database::fetchAll('SELECT id, razao_social, nome_fantasia FROM fornecedores WHERE ativo = 1 ORDER BY razao_social'),
            'produtos' => Database::fetchAll('SELECT id, nome, custo, estoque, codigo_barras FROM produtos WHERE ativo = 1 ORDER BY nome'),
        ], 'admin');
    }

    public function store(): void
    {
        $fornecedorId = (int) Request::input('fornecedor_id', 0);
        $dataCompra = (string) Request::input('data', date('Y-m-d'));
        $status = Request::input('status') === 'pendente' ? 'pendente' : 'recebida';
        $observacoes = trim((string) Request::input('observacoes', '')) ?: null;

        $this->validate(
            ['fornecedor_id' => $fornecedorId, 'data' => $dataCompra],
            ['fornecedor_id' => 'required|numeric', 'data' => 'required|date']
        );

        $fornecedor = Database::fetch('SELECT id FROM fornecedores WHERE id = ?', [$fornecedorId]);
        if (!$fornecedor) {
            flash('danger', 'Selecione um fornecedor valido.');
            $this->back();
        }

        $produtoIds = (array) Request::input('produto_id', []);
        $quantidades = (array) Request::input('quantidade', []);
        $custos = (array) Request::input('custo_unitario', []);
        $itens = [];

        foreach ($produtoIds as $index => $produtoId) {
            $produtoId = (int) $produtoId;
            $qtd = (int) ($quantidades[$index] ?? 0);
            $custo = (float) str_replace(',', '.', (string) ($custos[$index] ?? '0'));
            if ($produtoId <= 0 || $qtd <= 0) {
                continue;
            }
            $produto = Database::fetch('SELECT * FROM produtos WHERE id = ? AND ativo = 1', [$produtoId]);
            if (!$produto) {
                continue;
            }
            $custo = $custo >= 0 ? $custo : (float) $produto['custo'];
            if (isset($itens[$produtoId])) {
                $itens[$produtoId]['quantidade'] += $qtd;
                $itens[$produtoId]['custo'] = $custo;
            } else {
                $itens[$produtoId] = [
                    'produto' => $produto,
                    'quantidade' => $qtd,
                    'custo' => $custo,
                ];
            }
        }
        $itens = array_values($itens);

        if ($itens === []) {
            flash('danger', 'Adicione pelo menos um produto a compra.');
            $this->back();
        }

        $total = 0.0;
        foreach ($itens as $item) {
            $total += $item['custo'] * $item['quantidade'];
        }

        try {
            $compraId = Database::transaction(function () use ($itens, $total, $fornecedorId, $dataCompra, $status, $observacoes) {
                $compraId = Database::insert('compras', [
                    'fornecedor_id' => $fornecedorId,
                    'usuario_id' => Auth::id(),
                    'data' => $dataCompra,
                    'total' => $total,
                    'status' => $status,
                    'observacoes' => $observacoes,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                foreach ($itens as $item) {
                    Database::insert('itens_compra', [
                        'compra_id' => $compraId,
                        'produto_id' => (int) $item['produto']['id'],
                        'quantidade' => $item['quantidade'],
                        'custo_unitario' => $item['custo'],
                        'total' => $item['custo'] * $item['quantidade'],
                    ]);
                }

                if ($status === 'recebida') {
                    $this->aplicarEntrada($itens, $compraId);
                }

                return $compraId;
            });
        } catch (\Throwable $e) {
            flash('danger', 'Falha ao registrar a compra: ' . $e->getMessage());
            $this->back();
        }

        Audit::log('criar', 'compras', 'Compra #' . $compraId . ' registrada no valor de ' . money($total));
        flash('success', $status === 'recebida'
            ? 'Compra registrada e estoque atualizado.'
            : 'Compra registrada como pendente. Marque como recebida quando a mercadoria chegar.');
        $this->redirect('admin/compras/' . $compraId);
    }

    public function show(string $id): void
    {
        $compra = Database::fetch(
            'SELECT c.*, f.razao_social, f.nome_fantasia, f.telefone AS fornecedor_telefone, f.email AS fornecedor_email,
                    u.nome AS usuario_nome
               FROM compras c
               LEFT JOIN fornecedores f ON f.id = c.fornecedor_id
               LEFT JOIN usuarios u ON u.id = c.usuario_id
              WHERE c.id = ?',
            [(int) $id]
        );
        if (!$compra) {
            flash('danger', 'Compra nao encontrada.');
            $this->redirect('admin/compras');
        }

        $itens = Database::fetchAll(
            'SELECT ic.*, p.nome, p.codigo_barras, p.estoque
               FROM itens_compra ic
               INNER JOIN produtos p ON p.id = ic.produto_id
              WHERE ic.compra_id = ?
              ORDER BY ic.id',
            [(int) $id]
        );

        $this->view('admin/compras/show', [
            'titulo' => 'Compra #' . $id,
            'compra' => $compra,
            'itens' => $itens,
        ], 'admin');
    }

    public function receber(string $id): void
    {
        $compra = Database::fetch('SELECT * FROM compras WHERE id = ?', [(int) $id]);
        if (!$compra) {
            flash('danger', 'Compra nao encontrada.');
            $this->redirect('admin/compras');
        }
        if ($compra['status'] !== 'pendente') {
            flash('warning', 'Somente compras pendentes podem ser recebidas.');
            $this->redirect('admin/compras/' . $id);
        }

        $itens = $this->itensComProduto((int) $id);
        if ($itens === []) {
            flash('danger', 'Esta compra nao possui itens.');
            $this->redirect('admin/compras/' . $id);
        }

        Database::transaction(function () use ($compra, $itens, $id) {
            Database::update('compras', ['status' => 'recebida'], 'id = :id', ['id' => (int) $id]);
            $this->aplicarEntrada($itens, (int) $id);
        });

        Audit::log('receber', 'compras', 'Compra #' . $id . ' recebida e estoque atualizado');
        flash('success', 'Compra recebida. Estoque atualizado com sucesso.');
        $this->redirect('admin/compras/' . $id);
    }

    public function cancelar(string $id): void
    {
        $compra = Database::fetch('SELECT * FROM compras WHERE id = ?', [(int) $id]);
        if (!$compra) {
            flash('danger', 'Compra nao encontrada.');
            $this->redirect('admin/compras');
        }
        if ($compra['status'] === 'cancelada') {
            flash('warning', 'Esta compra ja esta cancelada.');
            $this->redirect('admin/compras/' . $id);
        }

        $itens = $this->itensComProduto((int) $id);

        Database::transaction(function () use ($compra, $itens, $id) {
            if ($compra['status'] === 'recebida') {
                foreach ($itens as $item) {
                    $estoqueAtual = (int) $item['produto']['estoque'];
                    $novoEstoque = max(0, $estoqueAtual - (int) $item['quantidade']);
                    Database::update('produtos', ['estoque' => $novoEstoque, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $item['produto']['id']]);
                    Database::insert('movimentacoes_estoque', [
                        'produto_id' => (int) $item['produto']['id'],
                        'tipo' => 'saida',
                        'quantidade' => (int) $item['quantidade'],
                        'custo_unitario' => (float) $item['custo_unitario'],
                        'motivo' => 'Estorno da compra #' . $id,
                        'referencia_tipo' => 'compra',
                        'referencia_id' => (int) $id,
                        'usuario_id' => Auth::id(),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            Database::update('compras', ['status' => 'cancelada'], 'id = :id', ['id' => (int) $id]);
        });

        Audit::log('cancelar', 'compras', 'Compra #' . $id . ' cancelada');
        flash('success', 'Compra cancelada' . ($compra['status'] === 'recebida' ? ' e estoque estornado.' : '.'));
        $this->redirect('admin/compras/' . $id);
    }

    public function delete(string $id): void
    {
        $compra = Database::fetch('SELECT * FROM compras WHERE id = ?', [(int) $id]);
        if (!$compra) {
            flash('danger', 'Compra nao encontrada.');
            $this->redirect('admin/compras');
        }
        if ($compra['status'] === 'recebida') {
            flash('warning', 'Cancele a compra antes de exclui-la (para estornar o estoque).');
            $this->redirect('admin/compras/' . $id);
        }

        Database::delete('compras', 'id = :id', ['id' => (int) $id]);
        Audit::log('excluir', 'compras', 'Compra #' . $id . ' excluida');
        flash('success', 'Compra excluida.');
        $this->redirect('admin/compras');
    }

    private function itensComProduto(int $compraId): array
    {
        $itens = Database::fetchAll(
            'SELECT ic.*, p.estoque, p.custo
               FROM itens_compra ic
               INNER JOIN produtos p ON p.id = ic.produto_id
              WHERE ic.compra_id = ?',
            [$compraId]
        );

        foreach ($itens as &$item) {
            $item['custo'] = (float) $item['custo_unitario'];
            $item['produto'] = [
                'id' => (int) $item['produto_id'],
                'estoque' => (int) $item['estoque'],
                'custo' => (float) $item['custo'],
            ];
        }
        unset($item);

        return $itens;
    }

    private function aplicarEntrada(array $itens, int $compraId): void
    {
        foreach ($itens as $item) {
            $produto = $item['produto'];
            $qtd = (int) $item['quantidade'];
            $custo = (float) $item['custo'];

            Database::update('produtos', [
                'estoque' => (int) $produto['estoque'] + $qtd,
                'custo' => $custo > 0 ? $custo : (float) $produto['custo'],
                'updated_at' => date('Y-m-d H:i:s'),
            ], 'id = :id', ['id' => (int) $produto['id']]);

            Database::insert('movimentacoes_estoque', [
                'produto_id' => (int) $produto['id'],
                'tipo' => 'entrada',
                'quantidade' => $qtd,
                'custo_unitario' => $custo,
                'motivo' => 'Compra #' . $compraId . ' (entrada por fornecedor)',
                'referencia_tipo' => 'compra',
                'referencia_id' => $compraId,
                'usuario_id' => Auth::id(),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
