<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;

/**
 * CRUD de servicos, categorias e vinculo com profissionais.
 */
class ServicoController extends Controller
{
    public function index(): void
    {
        $servicos = Database::fetchAll(
            "SELECT s.*, c.nome AS categoria_nome,
                    (SELECT COUNT(*) FROM profissional_servicos ps WHERE ps.servico_id = s.id) AS total_profissionais,
                    (SELECT COUNT(*) FROM agendamentos a WHERE a.servico_id = s.id) AS total_agendamentos
               FROM servicos s
               LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
              ORDER BY c.nome, s.nome"
        );

        $this->view('admin/servicos/index', [
            'titulo' => 'Servicos',
            'servicos' => $servicos,
            'categorias' => Database::fetchAll('SELECT * FROM categorias_servicos ORDER BY nome'),
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/servicos/form', [
            'titulo' => 'Novo Servico',
            'servico' => null,
            'categorias' => Database::fetchAll('SELECT * FROM categorias_servicos WHERE ativo = 1 ORDER BY nome'),
            'profissionais' => Database::fetchAll('SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome'),
            'selecionados' => [],
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'categoria_id' => 'required|numeric',
            'preco' => 'required|numeric',
            'duracao_minutos' => 'required|numeric',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $data['foto'] = upload_file($foto, 'servicos');
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $id = Database::insert('servicos', $data);
        $this->sincronizarProfissionais($id, (array) Request::input('profissionais', []));

        Audit::log('criar', 'servicos', 'Servico #' . $id . ' - ' . $data['nome']);
        flash('success', 'Servico cadastrado com sucesso.');
        $this->redirect('admin/servicos');
    }

    public function edit(string $id): void
    {
        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ?', [(int) $id]);
        if (!$servico) {
            flash('danger', 'Servico nao encontrado.');
            $this->redirect('admin/servicos');
        }

        $selecionados = array_column(
            Database::fetchAll('SELECT profissional_id FROM profissional_servicos WHERE servico_id = ?', [(int) $id]),
            'profissional_id'
        );

        $this->view('admin/servicos/form', [
            'titulo' => 'Editar Servico',
            'servico' => $servico,
            'categorias' => Database::fetchAll('SELECT * FROM categorias_servicos WHERE ativo = 1 ORDER BY nome'),
            'profissionais' => Database::fetchAll('SELECT * FROM profissionais WHERE ativo = 1 ORDER BY nome'),
            'selecionados' => array_map('intval', $selecionados),
        ], 'admin');
    }

    public function update(string $id): void
    {
        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ?', [(int) $id]);
        if (!$servico) {
            flash('danger', 'Servico nao encontrado.');
            $this->redirect('admin/servicos');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'categoria_id' => 'required|numeric',
            'preco' => 'required|numeric',
            'duracao_minutos' => 'required|numeric',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $novaFoto = upload_file($foto, 'servicos');
                if ($novaFoto) {
                    delete_upload($servico['foto']);
                    $data['foto'] = $novaFoto;
                }
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        Database::update('servicos', $data, 'id = :id', ['id' => (int) $id]);
        $this->sincronizarProfissionais((int) $id, (array) Request::input('profissionais', []));

        Audit::log('editar', 'servicos', 'Servico #' . $id . ' atualizado');
        flash('success', 'Servico atualizado com sucesso.');
        $this->redirect('admin/servicos');
    }

    public function delete(string $id): void
    {
        Database::update('servicos', ['ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'servicos', 'Servico #' . $id . ' desativado');
        flash('success', 'Servico desativado. O historico foi preservado.');
        $this->redirect('admin/servicos');
    }

    public function storeCategoria(): void
    {
        $nome = trim((string) Request::input('nome', ''));
        if (mb_strlen($nome) < 2) {
            flash('danger', 'Informe o nome da categoria.');
            $this->back();
        }

        Database::insert('categorias_servicos', [
            'nome' => $nome,
            'descricao' => trim((string) Request::input('descricao', '')) ?: null,
            'ativo' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'servicos', 'Categoria de servico criada: ' . $nome);
        flash('success', 'Categoria cadastrada.');
        $this->redirect('admin/servicos');
    }

    public function updateCategoria(string $id): void
    {
        $nome = trim((string) Request::input('nome', ''));
        if (mb_strlen($nome) < 2) {
            flash('danger', 'Informe o nome da categoria.');
            $this->back();
        }

        Database::update('categorias_servicos', [
            'nome' => $nome,
            'descricao' => trim((string) Request::input('descricao', '')) ?: null,
        ], 'id = :id', ['id' => (int) $id]);

        Audit::log('editar', 'servicos', 'Categoria de servico #' . $id . ' atualizada');
        flash('success', 'Categoria atualizada.');
        $this->redirect('admin/servicos');
    }

    public function deleteCategoria(string $id): void
    {
        Database::delete('categorias_servicos', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'servicos', 'Categoria de servico #' . $id . ' excluida');
        flash('success', 'Categoria excluida. Os servicos ficaram sem categoria.');
        $this->redirect('admin/servicos');
    }

    private function dadosFormulario(): array
    {
        return [
            'categoria_id' => (int) Request::input('categoria_id', 0) ?: null,
            'nome' => trim((string) Request::input('nome', '')),
            'descricao' => trim((string) Request::input('descricao', '')) ?: null,
            'preco' => (float) str_replace(',', '.', (string) Request::input('preco', '0')),
            'duracao_minutos' => (int) Request::input('duracao_minutos', 30),
            'comissao_percentual' => Request::input('comissao_percentual') !== '' ? (float) str_replace(',', '.', (string) Request::input('comissao_percentual')) : null,
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
        ];
    }

    private function sincronizarProfissionais(int $servicoId, array $profissionais): void
    {
        $profissionais = array_values(array_unique(array_map('intval', $profissionais)));
        Database::delete('profissional_servicos', 'servico_id = ?', [$servicoId]);
        foreach ($profissionais as $profissionalId) {
            if ($profissionalId > 0 && Database::fetch('SELECT id FROM profissionais WHERE id = ?', [$profissionalId])) {
                Database::insert('profissional_servicos', [
                    'profissional_id' => $profissionalId,
                    'servico_id' => $servicoId,
                ]);
            }
        }
    }
}
