<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * CRUD de fornecedores.
 */
class FornecedorController extends Controller
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $sql = 'SELECT f.*,
                       (SELECT COUNT(*) FROM produtos p WHERE p.fornecedor_id = f.id) AS total_produtos
                  FROM fornecedores f';
        if ($q !== '') {
            $sql .= ' WHERE f.razao_social LIKE ? OR f.nome_fantasia LIKE ? OR f.cnpj LIKE ?';
            $like = '%' . $q . '%';
            $params = [$like, $like, $like];
        }
        $sql .= ' ORDER BY f.razao_social';

        $this->view('admin/fornecedores/index', [
            'titulo' => 'Fornecedores',
            'fornecedores' => Database::fetchAll($sql, $params),
            'filtros' => ['q' => $q],
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/fornecedores/form', [
            'titulo' => 'Novo Fornecedor',
            'fornecedor' => null,
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'razao_social' => 'required|min:3|max:180',
            'email' => 'nullable|email|max:150',
        ]);

        $data['created_at'] = date('Y-m-d H:i:s');
        $id = Database::insert('fornecedores', $data);

        Audit::log('criar', 'fornecedores', 'Fornecedor #' . $id . ' - ' . $data['razao_social']);
        flash('success', 'Fornecedor cadastrado com sucesso.');
        $this->redirect('admin/fornecedores');
    }

    public function edit(string $id): void
    {
        $fornecedor = Database::fetch('SELECT * FROM fornecedores WHERE id = ?', [(int) $id]);
        if (!$fornecedor) {
            flash('danger', 'Fornecedor nao encontrado.');
            $this->redirect('admin/fornecedores');
        }

        $this->view('admin/fornecedores/form', [
            'titulo' => 'Editar Fornecedor',
            'fornecedor' => $fornecedor,
        ], 'admin');
    }

    public function update(string $id): void
    {
        $fornecedor = Database::fetch('SELECT id FROM fornecedores WHERE id = ?', [(int) $id]);
        if (!$fornecedor) {
            flash('danger', 'Fornecedor nao encontrado.');
            $this->redirect('admin/fornecedores');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'razao_social' => 'required|min:3|max:180',
            'email' => 'nullable|email|max:150',
        ]);

        Database::update('fornecedores', $data, 'id = :id', ['id' => (int) $id]);

        Audit::log('editar', 'fornecedores', 'Fornecedor #' . $id . ' atualizado');
        flash('success', 'Fornecedor atualizado com sucesso.');
        $this->redirect('admin/fornecedores');
    }

    public function delete(string $id): void
    {
        Database::update('fornecedores', ['ativo' => 0], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'fornecedores', 'Fornecedor #' . $id . ' desativado');
        flash('success', 'Fornecedor desativado.');
        $this->redirect('admin/fornecedores');
    }

    private function dadosFormulario(): array
    {
        return [
            'razao_social' => trim((string) Request::input('razao_social', '')),
            'nome_fantasia' => trim((string) Request::input('nome_fantasia', '')) ?: null,
            'cnpj' => trim((string) Request::input('cnpj', '')) ?: null,
            'responsavel' => trim((string) Request::input('responsavel', '')) ?: null,
            'telefone' => trim((string) Request::input('telefone', '')) ?: null,
            'whatsapp' => trim((string) Request::input('whatsapp', '')) ?: null,
            'email' => trim((string) Request::input('email', '')) ?: null,
            'cep' => trim((string) Request::input('cep', '')) ?: null,
            'endereco' => trim((string) Request::input('endereco', '')) ?: null,
            'numero' => trim((string) Request::input('numero', '')) ?: null,
            'bairro' => trim((string) Request::input('bairro', '')) ?: null,
            'cidade' => trim((string) Request::input('cidade', '')) ?: null,
            'estado' => strtoupper(trim((string) Request::input('estado', ''))) ?: null,
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
        ];
    }
}
