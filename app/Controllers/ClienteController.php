<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;

/**
 * CRUD de clientes com historico e adequacao a LGPD.
 */
class ClienteController extends Controller
{
    public function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $ativo = (string) ($_GET['ativo'] ?? '');

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(c.nome LIKE ? OR c.cpf LIKE ? OR c.telefone LIKE ? OR c.whatsapp LIKE ? OR c.email LIKE ? OR c.codigo LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if ($ativo === '1' || $ativo === '0') {
            $where[] = 'c.ativo = ?';
            $params[] = (int) $ativo;
        }

        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM agendamentos a WHERE a.cliente_id = c.id) AS total_agendamentos,
                       (SELECT MAX(a.data) FROM agendamentos a WHERE a.cliente_id = c.id AND a.status = 'concluido') AS ultima_visita,
                       (SELECT COALESCE(SUM(pg.valor),0) FROM pagamentos pg
                          INNER JOIN atendimentos at ON at.id = pg.atendimento_id
                         WHERE at.cliente_id = c.id) AS total_gasto
                  FROM clientes c";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY c.nome LIMIT 500';

        $this->view('admin/clientes/index', [
            'titulo' => 'Clientes',
            'clientes' => Database::fetchAll($sql, $params),
            'filtros' => ['q' => $q, 'ativo' => $ativo],
        ], 'admin');
    }

    public function buscar(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        if ($q === '') {
            $this->json(['ok' => true, 'clientes' => []]);
        }
        $like = '%' . $q . '%';
        $clientes = Database::fetchAll(
            'SELECT id, codigo, nome, telefone, whatsapp, email
               FROM clientes
              WHERE ativo = 1 AND (nome LIKE ? OR cpf LIKE ? OR telefone LIKE ? OR whatsapp LIKE ?)
              ORDER BY nome LIMIT 15',
            [$like, $like, $like, $like]
        );
        $this->json(['ok' => true, 'clientes' => $clientes]);
    }

    public function create(): void
    {
        $this->view('admin/clientes/form', [
            'titulo' => 'Novo Cliente',
            'cliente' => null,
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'email' => 'nullable|email|max:150',
            'telefone' => 'required|max:30',
            'cpf' => 'nullable|cpf',
            'data_nascimento' => 'nullable|date',
            'cep' => 'nullable|max:10',
            'estado' => 'nullable|max:2',
        ]);

        if (!empty($data['cpf']) && Database::fetch('SELECT id FROM clientes WHERE cpf = ?', [$data['cpf']])) {
            flash('danger', 'Ja existe um cliente cadastrado com este CPF.');
            set_old($data);
            $this->back();
        }

        $data['codigo'] = $this->gerarCodigo();
        $data['created_at'] = date('Y-m-d H:i:s');
        $id = Database::insert('clientes', $data);

        Audit::log('criar', 'clientes', 'Cliente #' . $id . ' - ' . $data['nome']);
        flash('success', 'Cliente cadastrado com sucesso.');
        $this->redirect('admin/clientes/' . $id);
    }

    public function show(string $id): void
    {
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [(int) $id]);
        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/clientes');
        }

        $agendamentos = Database::fetchAll(
            'SELECT a.*, s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.cliente_id = ?
              ORDER BY a.data DESC, a.hora_inicio DESC
              LIMIT 50',
            [(int) $id]
        );

        $atendimentos = Database::fetchAll(
            'SELECT at.*, p.nome AS profissional_nome,
                    (SELECT COUNT(*) FROM pagamentos pg WHERE pg.atendimento_id = at.id) AS pagamentos
               FROM atendimentos at
               INNER JOIN profissionais p ON p.id = at.profissional_id
              WHERE at.cliente_id = ?
              ORDER BY at.data DESC LIMIT 50',
            [(int) $id]
        );

        $totalGasto = (float) Database::fetchColumn(
            'SELECT COALESCE(SUM(pg.valor),0) FROM pagamentos pg
               INNER JOIN atendimentos at ON at.id = pg.atendimento_id
              WHERE at.cliente_id = ?',
            [(int) $id]
        );

        $pendentes = Database::fetchAll(
            "SELECT * FROM contas_receber WHERE cliente_id = ? AND status = 'pendente' ORDER BY vencimento",
            [(int) $id]
        );

        $fidelidade = Database::fetchAll(
            'SELECT * FROM fidelidade WHERE cliente_id = ? ORDER BY data DESC LIMIT 20',
            [(int) $id]
        );

        $this->view('admin/clientes/show', [
            'titulo' => 'Cliente - ' . $cliente['nome'],
            'cliente' => $cliente,
            'agendamentos' => $agendamentos,
            'atendimentos' => $atendimentos,
            'totalGasto' => $totalGasto,
            'pendentes' => $pendentes,
            'fidelidade' => $fidelidade,
        ], 'admin');
    }

    public function edit(string $id): void
    {
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [(int) $id]);
        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/clientes');
        }

        $this->view('admin/clientes/form', [
            'titulo' => 'Editar Cliente',
            'cliente' => $cliente,
        ], 'admin');
    }

    public function update(string $id): void
    {
        $cliente = Database::fetch('SELECT id FROM clientes WHERE id = ?', [(int) $id]);
        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/clientes');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'email' => 'nullable|email|max:150',
            'telefone' => 'required|max:30',
            'cpf' => 'nullable|cpf',
            'data_nascimento' => 'nullable|date',
        ]);

        if (!empty($data['cpf'])) {
            $duplicado = Database::fetch('SELECT id FROM clientes WHERE cpf = ? AND id <> ?', [$data['cpf'], (int) $id]);
            if ($duplicado) {
                flash('danger', 'Ja existe outro cliente com este CPF.');
                set_old($data);
                $this->back();
            }
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        Database::update('clientes', $data, 'id = :id', ['id' => (int) $id]);

        Audit::log('editar', 'clientes', 'Cliente #' . $id . ' atualizado');
        flash('success', 'Cliente atualizado com sucesso.');
        $this->redirect('admin/clientes/' . $id);
    }

    public function delete(string $id): void
    {
        $cliente = Database::fetch('SELECT id, nome FROM clientes WHERE id = ?', [(int) $id]);
        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/clientes');
        }

        Database::update('clientes', ['ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'clientes', 'Cliente #' . $id . ' desativado');
        flash('success', 'Cliente desativado. O historico foi preservado.');
        $this->redirect('admin/clientes');
    }

    /**
     * Direito ao esquecimento (LGPD): anonimiza dados pessoais mantendo historico financeiro.
     */
    public function anonimizar(string $id): void
    {
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [(int) $id]);
        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/clientes');
        }

        $novoNome = 'Cliente Anonimizado #' . $id;
        foreach (['nome' => $novoNome, 'cpf' => null, 'telefone' => null, 'whatsapp' => null, 'email' => null,
                  'cep' => null, 'endereco' => null, 'numero' => null, 'complemento' => null, 'bairro' => null,
                  'observacoes' => 'Dados anonimizados a pedido do titular (LGPD).', 'preferencias' => null,
                  'data_nascimento' => null, 'ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')] as $key => $value) {
            $dados[$key] = $value;
        }

        Database::update('clientes', $dados, 'id = :id', ['id' => (int) $id]);
        Audit::log('anonimizar', 'clientes', 'Dados do cliente #' . $id . ' anonimizados por solicitacao LGPD');
        flash('success', 'Dados pessoais anonimizados conforme a LGPD. Historico financeiro preservado.');
        $this->redirect('admin/clientes');
    }

    private function dadosFormulario(): array
    {
        return [
            'nome' => trim((string) Request::input('nome', '')),
            'cpf' => trim((string) Request::input('cpf', '')) ?: null,
            'data_nascimento' => Request::input('data_nascimento') ?: null,
            'sexo' => in_array(Request::input('sexo'), ['F', 'M', 'O'], true) ? Request::input('sexo') : null,
            'telefone' => trim((string) Request::input('telefone', '')),
            'whatsapp' => trim((string) Request::input('whatsapp', '')) ?: null,
            'email' => trim((string) Request::input('email', '')) ?: null,
            'cep' => trim((string) Request::input('cep', '')) ?: null,
            'endereco' => trim((string) Request::input('endereco', '')) ?: null,
            'numero' => trim((string) Request::input('numero', '')) ?: null,
            'complemento' => trim((string) Request::input('complemento', '')) ?: null,
            'bairro' => trim((string) Request::input('bairro', '')) ?: null,
            'cidade' => trim((string) Request::input('cidade', '')) ?: null,
            'estado' => strtoupper(trim((string) Request::input('estado', ''))) ?: null,
            'observacoes' => trim((string) Request::input('observacoes', '')) ?: null,
            'preferencias' => trim((string) Request::input('preferencias', '')) ?: null,
            'vip' => Request::input('vip') ? 1 : 0,
            'consentimento_lgpd' => Request::input('consentimento_lgpd') ? 1 : 0,
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
        ];
    }

    private function gerarCodigo(): string
    {
        $ultimo = (int) Database::fetchColumn('SELECT COALESCE(MAX(id),0) FROM clientes');
        do {
            $ultimo++;
            $codigo = 'CLI' . str_pad((string) $ultimo, 4, '0', STR_PAD_LEFT);
        } while (Database::fetch('SELECT id FROM clientes WHERE codigo = ?', [$codigo]));
        return $codigo;
    }
}
