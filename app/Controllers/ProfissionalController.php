<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;

/**
 * CRUD de profissionais, disponibilidade semanal e bloqueios de agenda.
 */
class ProfissionalController extends Controller
{
    public function index(): void
    {
        $profissionais = Database::fetchAll(
            "SELECT p.*,
                    (SELECT COUNT(*) FROM agendamentos a WHERE a.profissional_id = p.id AND a.status = 'concluido') AS total_atendimentos,
                    (SELECT COALESCE(SUM(c.valor),0) FROM comissoes c WHERE c.profissional_id = p.id AND c.status = 'pendente') AS comissoes_pendentes
               FROM profissionais p
              ORDER BY p.nome"
        );

        $this->view('admin/profissionais/index', [
            'titulo' => 'Profissionais',
            'profissionais' => $profissionais,
        ], 'admin');
    }

    public function create(): void
    {
        $this->view('admin/profissionais/form', [
            'titulo' => 'Novo Profissional',
            'profissional' => null,
            'servicos' => Database::fetchAll('SELECT * FROM servicos WHERE ativo = 1 ORDER BY nome'),
            'selecionados' => [],
        ], 'admin');
    }

    public function store(): void
    {
        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'email' => 'nullable|email|max:150',
            'comissao_percentual' => 'required|numeric',
            'cpf' => 'nullable|cpf',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto) {
                $data['foto'] = upload_file($foto, 'profissionais');
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $id = Database::insert('profissionais', $data);
        $this->sincronizarServicos($id, (array) Request::input('servicos', []));

        Audit::log('criar', 'profissionais', 'Profissional #' . $id . ' - ' . $data['nome']);
        flash('success', 'Profissional cadastrado com sucesso.');
        $this->redirect('admin/profissionais');
    }

    public function edit(string $id): void
    {
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        $selecionados = array_column(
            Database::fetchAll('SELECT servico_id FROM profissional_servicos WHERE profissional_id = ?', [(int) $id]),
            'servico_id'
        );

        $this->view('admin/profissionais/form', [
            'titulo' => 'Editar Profissional',
            'profissional' => $profissional,
            'servicos' => Database::fetchAll('SELECT * FROM servicos WHERE ativo = 1 ORDER BY nome'),
            'selecionados' => array_map('intval', $selecionados),
        ], 'admin');
    }

    public function update(string $id): void
    {
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        $data = $this->dadosFormulario();
        $this->validate($data, [
            'nome' => 'required|min:3|max:150',
            'email' => 'nullable|email|max:150',
            'comissao_percentual' => 'required|numeric',
            'cpf' => 'nullable|cpf',
        ]);

        try {
            $foto = Request::file('foto');
            if ($foto && ($foto['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $novaFoto = upload_file($foto, 'profissionais');
                if ($novaFoto) {
                    delete_upload($profissional['foto']);
                    $data['foto'] = $novaFoto;
                }
            }
        } catch (\RuntimeException $e) {
            flash('danger', $e->getMessage());
            set_old($data);
            $this->back();
        }

        $data['updated_at'] = date('Y-m-d H:i:s');
        Database::update('profissionais', $data, 'id = :id', ['id' => (int) $id]);
        $this->sincronizarServicos((int) $id, (array) Request::input('servicos', []));

        Audit::log('editar', 'profissionais', 'Profissional #' . $id . ' atualizado');
        flash('success', 'Profissional atualizado com sucesso.');
        $this->redirect('admin/profissionais');
    }

    public function delete(string $id): void
    {
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        Database::update('profissionais', ['ativo' => 0, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => (int) $id]);
        Audit::log('desativar', 'profissionais', 'Profissional #' . $id . ' desativado');
        flash('success', 'Profissional desativado. O historico foi preservado.');
        $this->redirect('admin/profissionais');
    }

    public function agenda(string $id): void
    {
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        $disponibilidades = [];
        $rows = Database::fetchAll('SELECT * FROM disponibilidade_profissionais WHERE profissional_id = ? ORDER BY dia_semana', [(int) $id]);
        foreach ($rows as $row) {
            $disponibilidades[(int) $row['dia_semana']] = $row;
        }

        $bloqueios = Database::fetchAll(
            'SELECT * FROM bloqueios_agenda WHERE profissional_id = ? ORDER BY data_inicio DESC LIMIT 50',
            [(int) $id]
        );

        $horariosSalao = [];
        foreach (Database::fetchAll('SELECT * FROM horarios_funcionamento ORDER BY dia_semana') as $row) {
            $horariosSalao[(int) $row['dia_semana']] = $row;
        }

        $this->view('admin/profissionais/agenda', [
            'titulo' => 'Agenda de ' . $profissional['nome'],
            'profissional' => $profissional,
            'disponibilidades' => $disponibilidades,
            'bloqueios' => $bloqueios,
            'horariosSalao' => $horariosSalao,
        ], 'admin');
    }

    public function salvarDisponibilidade(string $id): void
    {
        $profissional = Database::fetch('SELECT id FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        $dias = (array) Request::input('dias', []);
        $inicios = (array) Request::input('hora_inicio', []);
        $fins = (array) Request::input('hora_fim', []);
        $almocosInicio = (array) Request::input('intervalo_inicio', []);
        $almocosFim = (array) Request::input('intervalo_fim', []);

        Database::transaction(function () use ($id, $dias, $inicios, $fins, $almocosInicio, $almocosFim) {
            Database::delete('disponibilidade_profissionais', 'profissional_id = ?', [(int) $id]);
            foreach (range(0, 6) as $dia) {
                if (!isset($dias[$dia]) || $dias[$dia] !== '1') {
                    continue;
                }
                $inicio = $inicios[$dia] ?? '';
                $fim = $fins[$dia] ?? '';
                if ($inicio === '' || $fim === '' || $inicio >= $fim) {
                    continue;
                }
                Database::insert('disponibilidade_profissionais', [
                    'profissional_id' => (int) $id,
                    'dia_semana' => $dia,
                    'hora_inicio' => $inicio . ':00',
                    'hora_fim' => $fim . ':00',
                    'intervalo_inicio' => !empty($almocosInicio[$dia]) ? $almocosInicio[$dia] . ':00' : null,
                    'intervalo_fim' => !empty($almocosFim[$dia]) ? $almocosFim[$dia] . ':00' : null,
                    'ativo' => 1,
                ]);
            }
        });

        Audit::log('editar', 'profissionais', 'Disponibilidade do profissional #' . $id . ' atualizada');
        flash('success', 'Disponibilidade semanal salva.');
        $this->redirect('admin/profissionais/' . $id . '/agenda');
    }

    public function storeBloqueio(string $id): void
    {
        $profissional = Database::fetch('SELECT id FROM profissionais WHERE id = ?', [(int) $id]);
        if (!$profissional) {
            flash('danger', 'Profissional nao encontrado.');
            $this->redirect('admin/profissionais');
        }

        $data = [
            'data_inicio' => str_replace('T', ' ', (string) Request::input('data_inicio', '')) . (strlen((string) Request::input('data_inicio', '')) === 16 ? ':00' : ''),
            'data_fim' => str_replace('T', ' ', (string) Request::input('data_fim', '')) . (strlen((string) Request::input('data_fim', '')) === 16 ? ':00' : ''),
            'tipo' => (string) Request::input('tipo', 'outro'),
            'motivo' => trim((string) Request::input('motivo', '')),
        ];

        if ($data['data_inicio'] === '' || $data['data_fim'] === '' || $data['data_inicio'] >= $data['data_fim']) {
            flash('danger', 'Informe um periodo valido para o bloqueio.');
            $this->back();
        }

        if (!in_array($data['tipo'], ['folga', 'ferias', 'feriado', 'outro'], true)) {
            $data['tipo'] = 'outro';
        }

        Database::insert('bloqueios_agenda', [
            'profissional_id' => (int) $id,
            'data_inicio' => $data['data_inicio'],
            'data_fim' => $data['data_fim'],
            'tipo' => $data['tipo'],
            'motivo' => $data['motivo'] ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'profissionais', 'Bloqueio de agenda criado para o profissional #' . $id);
        flash('success', 'Bloqueio registrado na agenda.');
        $this->redirect('admin/profissionais/' . $id . '/agenda');
    }

    public function removerBloqueio(string $id): void
    {
        Database::delete('bloqueios_agenda', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'profissionais', 'Bloqueio #' . $id . ' removido');
        flash('success', 'Bloqueio removido.');
        $this->back();
    }

    private function dadosFormulario(): array
    {
        return [
            'nome' => trim((string) Request::input('nome', '')),
            'cpf' => trim((string) Request::input('cpf', '')) ?: null,
            'telefone' => trim((string) Request::input('telefone', '')) ?: null,
            'email' => trim((string) Request::input('email', '')) ?: null,
            'endereco' => trim((string) Request::input('endereco', '')) ?: null,
            'especialidades' => trim((string) Request::input('especialidades', '')) ?: null,
            'comissao_percentual' => (float) str_replace(',', '.', (string) Request::input('comissao_percentual', '40')),
            'ativo' => Request::input('ativo') === '0' ? 0 : 1,
        ];
    }

    private function sincronizarServicos(int $profissionalId, array $servicos): void
    {
        $servicos = array_values(array_unique(array_map('intval', $servicos)));
        Database::delete('profissional_servicos', 'profissional_id = ?', [$profissionalId]);
        foreach ($servicos as $servicoId) {
            if ($servicoId > 0 && Database::fetch('SELECT id FROM servicos WHERE id = ?', [$servicoId])) {
                Database::insert('profissional_servicos', [
                    'profissional_id' => $profissionalId,
                    'servico_id' => $servicoId,
                ]);
            }
        }
    }
}
