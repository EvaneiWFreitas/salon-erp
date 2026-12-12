<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Usuarios, perfis de acesso e permissoes.
 */
class UsuarioController extends Controller
{
    public function index(): void
    {
        $usuarios = Database::fetchAll(
            'SELECT u.*, p.nome AS perfil_nome, pr.nome AS profissional_nome
               FROM usuarios u
               LEFT JOIN perfis p ON p.id = u.perfil_id
               LEFT JOIN profissionais pr ON pr.id = u.profissional_id
              ORDER BY u.nome'
        );

        $this->view('admin/usuarios/index', [
            'titulo' => 'Usuarios e Acessos',
            'usuarios' => $usuarios,
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/usuarios/form', [
            'titulo' => 'Novo Usuario',
            'usuario' => null,
            'perfis' => Database::fetchAll('SELECT * FROM perfis ORDER BY nome'),
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome'),
        ], 'admin');
    }

    public function store(): void
    {
        $nome = trim((string) Request::input('nome', ''));
        $email = strtolower(trim((string) Request::input('email', '')));
        $senha = (string) Request::input('senha', '');
        $perfilId = (int) Request::input('perfil_id', 0);

        $this->validate(['nome' => $nome, 'email' => $email, 'senha' => $senha, 'perfil_id' => $perfilId], [
            'nome' => 'required|min:3|max:150',
            'email' => 'required|email|max:150',
            'senha' => 'required|min:6',
            'perfil_id' => 'required|numeric',
        ]);

        if (Database::fetch('SELECT id FROM usuarios WHERE email = ?', [$email])) {
            flash('danger', 'Ja existe um usuario com este e-mail.');
            set_old(['nome' => $nome, 'email' => $email]);
            $this->back();
        }

        $id = Database::insert('usuarios', [
            'nome' => $nome,
            'email' => $email,
            'senha' => password_hash($senha, PASSWORD_DEFAULT),
            'perfil_id' => $perfilId,
            'profissional_id' => (int) Request::input('profissional_id', 0) ?: null,
            'telefone' => trim((string) Request::input('telefone', '')) ?: null,
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'usuarios', 'Usuario #' . $id . ' - ' . $nome);
        flash('success', 'Usuario cadastrado com sucesso.');
        $this->redirect('admin/usuarios');
    }

    public function edit(string $id): void
    {
        $usuario = Database::fetch('SELECT * FROM usuarios WHERE id = ?', [(int) $id]);
        if (!$usuario) {
            flash('danger', 'Usuario nao encontrado.');
            $this->redirect('admin/usuarios');
        }

        $this->view('admin/usuarios/form', [
            'titulo' => 'Editar Usuario',
            'usuario' => $usuario,
            'perfis' => Database::fetchAll('SELECT * FROM perfis ORDER BY nome'),
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais WHERE ativo = 1 ORDER BY nome'),
        ], 'admin');
    }

    public function update(string $id): void
    {
        $usuario = Database::fetch('SELECT * FROM usuarios WHERE id = ?', [(int) $id]);
        if (!$usuario) {
            flash('danger', 'Usuario nao encontrado.');
            $this->redirect('admin/usuarios');
        }

        $nome = trim((string) Request::input('nome', ''));
        $email = strtolower(trim((string) Request::input('email', '')));
        $senha = (string) Request::input('senha', '');

        $this->validate(['nome' => $nome, 'email' => $email], [
            'nome' => 'required|min:3|max:150',
            'email' => 'required|email|max:150',
        ]);

        if (Database::fetch('SELECT id FROM usuarios WHERE email = ? AND id <> ?', [$email, (int) $id])) {
            flash('danger', 'Ja existe outro usuario com este e-mail.');
            $this->back();
        }

        $ativo = Request::input('ativo') === '0' ? 0 : 1;
        if ((int) $id === (int) Auth::id() && $ativo === 0) {
            flash('danger', 'Voce nao pode desativar o seu proprio usuario.');
            $this->back();
        }

        $data = [
            'nome' => $nome,
            'email' => $email,
            'perfil_id' => (int) Request::input('perfil_id', $usuario['perfil_id']),
            'profissional_id' => (int) Request::input('profissional_id', 0) ?: null,
            'telefone' => trim((string) Request::input('telefone', '')) ?: null,
            'ativo' => $ativo,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($senha !== '') {
            if (strlen($senha) < 6) {
                flash('danger', 'A nova senha deve ter pelo menos 6 caracteres.');
                $this->back();
            }
            $data['senha'] = password_hash($senha, PASSWORD_DEFAULT);
        }

        Database::update('usuarios', $data, 'id = :id', ['id' => (int) $id]);

        Audit::log('editar', 'usuarios', 'Usuario #' . $id . ' atualizado');
        flash('success', 'Usuario atualizado com sucesso.');
        $this->redirect('admin/usuarios');
    }

    public function delete(string $id): void
    {
        if ((int) $id === (int) Auth::id()) {
            flash('danger', 'Voce nao pode excluir o seu proprio usuario.');
            $this->redirect('admin/usuarios');
        }

        Database::update('usuarios', ['ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'usuarios', 'Usuario #' . $id . ' desativado');
        flash('success', 'Usuario desativado.');
        $this->redirect('admin/usuarios');
    }

    public function perfis(): void
    {
        $permissoes = Database::fetchAll('SELECT * FROM permissoes ORDER BY modulo, nome');
        $perfis = Database::fetchAll('SELECT * FROM perfis ORDER BY id');
        $mapa = [];
        foreach (Database::fetchAll('SELECT perfil_id, permissao_id FROM perfil_permissoes') as $row) {
            $mapa[(int) $row['perfil_id']][(int) $row['permissao_id']] = true;
        }

        $grupos = [];
        foreach ($permissoes as $permissao) {
            $grupos[$permissao['modulo']][] = $permissao;
        }

        $this->view('admin/usuarios/perfis', [
            'titulo' => 'Perfis e Permissoes',
            'perfis' => $perfis,
            'grupos' => $grupos,
            'mapa' => $mapa,
        ], 'admin');
    }

    public function salvarPerfil(string $id): void
    {
        $perfil = Database::fetch('SELECT * FROM perfis WHERE id = ?', [(int) $id]);
        if (!$perfil) {
            flash('danger', 'Perfil nao encontrado.');
            $this->redirect('admin/usuarios/perfis');
        }

        $ids = array_map('intval', (array) Request::input('permissoes', []));
        $validos = array_column(Database::fetchAll('SELECT id FROM permissoes'), 'id');
        $ids = array_values(array_intersect($ids, array_map('intval', $validos)));

        Database::transaction(function () use ($id, $ids) {
            Database::delete('perfil_permissoes', 'perfil_id = ?', [(int) $id]);
            foreach ($ids as $permissaoId) {
                Database::insert('perfil_permissoes', [
                    'perfil_id' => (int) $id,
                    'permissao_id' => $permissaoId,
                ]);
            }
        });

        Audit::log('editar', 'usuarios', 'Permissoes do perfil #' . $id . ' atualizadas');
        flash('success', 'Permissoes do perfil ' . $perfil['nome'] . ' atualizadas.');
        $this->redirect('admin/usuarios/perfis');
    }
}
