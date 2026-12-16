<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\AvailabilityService;
use App\Services\WhatsAppService;

/**
 * APIs publicas e regras de agendamento online.
 */
class BookingController extends Controller
{
public function categorias(): void
    {
        $categorias = Database::fetchAll(
            'SELECT c.id, c.nome,
                    (SELECT COUNT(*) FROM servicos s WHERE s.categoria_id = c.id AND s.ativo = 1) AS total_servicos
               FROM categorias_servicos c
              WHERE c.ativo = 1
              ORDER BY c.nome'
        );
        $this->json(['ok' => true, 'categorias' => $categorias]);
    }

    public function servicos(): void
    {
        $categoriaId = (int) Request::input('categoria_id', 0);
        $params = [];
        $where = 's.ativo = 1';
        if ($categoriaId > 0) {
            $where .= ' AND s.categoria_id = ?';
            $params[] = $categoriaId;
        }

        $servicos = Database::fetchAll(
            "SELECT s.id, s.nome, s.descricao, s.preco, s.duracao_minutos, s.categoria_id, c.nome AS categoria_nome,
                    (SELECT COUNT(*) FROM profissional_servicos ps INNER JOIN profissionais p ON p.id = ps.profissional_id
                      WHERE ps.servico_id = s.id AND p.ativo = 1) AS total_profissionais
               FROM servicos s
               LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
              WHERE {$where}
              ORDER BY s.nome",
            $params
        );

        $this->json(['ok' => true, 'servicos' => $servicos]);
    }

    public function profissionais(): void
    {
        $servicoId = (int) Request::input('servico_id', 0);
        $profissionais = Database::fetchAll(
            'SELECT p.id, p.nome, p.especialidades, p.foto
               FROM profissionais p
               INNER JOIN profissional_servicos ps ON ps.profissional_id = p.id
              WHERE ps.servico_id = ? AND p.ativo = 1
              ORDER BY p.nome',
            [$servicoId]
        );
        $this->json(['ok' => true, 'profissionais' => $profissionais]);
    }

    public function horarios(): void
    {
        $servicoId = (int) Request::input('servico_id', 0);
        $profissionalId = (int) Request::input('profissional_id', 0);
        $data = (string) Request::input('data', '');

        if ($servicoId <= 0 || $profissionalId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            $this->json(['ok' => false, 'message' => 'Informe servico, profissional e data validos.', 'slots' => []], 422);
        }

        $resultado = AvailabilityService::slots($profissionalId, $servicoId, $data);
        $this->json($resultado);
    }

    public function store(): void
    {
        $data = Request::all();
        $errors = \App\Core\Validator::make($data, [
            'servico_id' => 'required|numeric',
            'profissional_id' => 'required|numeric',
            'data' => 'required|date',
            'hora_inicio' => 'required',
            'nome' => 'required|min:3|max:150',
            'telefone' => 'required|min:8|max:30',
            'whatsapp' => 'required|min:8|max:30',
            'email' => 'nullable|email|max:150',
            'consentimento' => 'required',
        ]);

        if ($errors !== []) {
            $this->json(['ok' => false, 'message' => implode(' ', array_values($errors)), 'errors' => $errors], 422);
        }

        $servico = Database::fetch('SELECT * FROM servicos WHERE id = ? AND ativo = 1', [(int) $data['servico_id']]);
        $profissional = Database::fetch('SELECT * FROM profissionais WHERE id = ? AND ativo = 1', [(int) $data['profissional_id']]);

        if (!$servico || !$profissional) {
            $this->json(['ok' => false, 'message' => 'Servico ou profissional nao disponivel.'], 422);
        }

        $vinculo = Database::fetch(
            'SELECT id FROM profissional_servicos WHERE profissional_id = ? AND servico_id = ?',
            [(int) $profissional['id'], (int) $servico['id']]
        );
        if (!$vinculo) {
            $this->json(['ok' => false, 'message' => 'Este profissional nao executa o servico selecionado.'], 422);
        }

        $dataAgendamento = (string) $data['data'];
        $horaInicio = substr((string) $data['hora_inicio'], 0, 5);

        // Confere se o horario realmente esta disponivel
        $disponibilidade = AvailabilityService::slots((int) $profissional['id'], (int) $servico['id'], $dataAgendamento);
        $slotsLivres = array_filter($disponibilidade['slots'] ?? [], static fn (array $slot): bool => (bool) ($slot['disponivel'] ?? true));
        $horariosValidos = array_column($slotsLivres, 'hora');
        if (!in_array($horaInicio, $horariosValidos, true)) {
            $this->json(['ok' => false, 'message' => $disponibilidade['motivo'] ?: 'Horario indisponivel. Escolha outro.'], 422);
        }

        $horaFim = AvailabilityService::horaFim($horaInicio, (int) $servico['duracao_minutos'], $dataAgendamento);

        try {
            $agendamentoId = Database::transaction(function () use ($data, $servico, $profissional, $dataAgendamento, $horaInicio, $horaFim) {
                // Bloqueia o profissional durante a checagem para evitar duas reservas simultaneas.
                Database::fetch('SELECT id FROM profissionais WHERE id = ? FOR UPDATE', [(int) $profissional['id']]);

                if (AvailabilityService::hasConflict((int) $profissional['id'], $dataAgendamento, $horaInicio, $horaFim)) {
                    throw new \RuntimeException('Este horario acabou de ser reservado por outra pessoa. Escolha outro horario.');
                }

                $clienteId = $this->findOrCreateCliente($data);

                $status = setting('agendamento_confirmacao_automatica', '0') === '1' ? 'confirmado' : 'pendente';
                $codigo = $this->gerarCodigo();

                $id = Database::insert('agendamentos', [
                    'codigo' => $codigo,
                    'cliente_id' => $clienteId,
                    'profissional_id' => (int) $profissional['id'],
                    'servico_id' => (int) $servico['id'],
                    'data' => $dataAgendamento,
                    'hora_inicio' => $horaInicio . ':00',
                    'hora_fim' => $horaFim,
                    'status' => $status,
                    'origem' => 'online',
                    'valor' => (float) $servico['preco'],
                    'observacoes' => trim((string) ($data['observacoes'] ?? '')) ?: null,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                Database::insert('historico_agendamentos', [
                    'agendamento_id' => $id,
                    'usuario_id' => null,
                    'acao' => 'criado',
                    'detalhes' => 'Agendamento realizado pelo site',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                return $id;
            });
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $agendamento = $this->detalhe((int) $agendamentoId);
        if ($agendamento) {
            WhatsAppService::notifyNewAppointment($agendamento);
            if (($agendamento['status'] ?? '') === 'confirmado') {
                WhatsAppService::notifyStatus($agendamento, 'confirmado');
            }
        }

        $this->json([
            'ok' => true,
            'message' => 'Agendamento realizado com sucesso!',
            'codigo' => $agendamento['codigo'] ?? '',
            'redirect' => url('agendamento/confirmacao/' . ($agendamento['codigo'] ?? '')),
        ]);
    }

    public function cancelar(): void
    {
        $codigo = strtoupper(trim((string) Request::input('codigo', '')));
        $contato = trim((string) Request::input('contato', ''));
        $motivo = trim((string) Request::input('motivo', ''));
        $agendamento = $this->detalhePorCodigo($codigo);

        if (!$agendamento) {
            $this->responderConsulta(false, 'Agendamento nao encontrado.', $codigo);
        }

        if (!in_array($agendamento['status'], ['pendente', 'confirmado'], true)) {
            $this->responderConsulta(false, 'Este agendamento nao pode mais ser cancelado.', $codigo);
        }

        if (!$this->contatoConfere($agendamento, $contato)) {
            $this->responderConsulta(false, 'O contato informado nao corresponde ao cadastro do agendamento.', $codigo);
        }

        $horasPolitica = (int) setting('politica_cancelamento_horas', 24);
        $inicio = strtotime($agendamento['data'] . ' ' . $agendamento['hora_inicio']);
        if ($inicio - time() < $horasPolitica * 3600) {
            $this->responderConsulta(false, 'Cancelamentos so sao permitidos com ' . $horasPolitica . ' horas de antecedencia.', $codigo);
        }

        Database::update('agendamentos', [
            'status' => 'cancelado',
            'motivo_cancelamento' => $motivo ?: 'Cancelado pelo cliente',
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int) $agendamento['id']]);

        Database::insert('historico_agendamentos', [
            'agendamento_id' => (int) $agendamento['id'],
            'usuario_id' => null,
            'acao' => 'cancelado',
            'detalhes' => 'Cancelado pelo cliente. Motivo: ' . ($motivo ?: 'nao informado'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        WhatsAppService::notifyStatus($agendamento, 'cancelado', $motivo);

        $this->responderConsulta(true, 'Agendamento cancelado com sucesso.', $codigo);
    }

    public function alterar(): void
    {
        $codigo = strtoupper(trim((string) Request::input('codigo', '')));
        $contato = trim((string) Request::input('contato', ''));
        $mensagem = trim((string) Request::input('mensagem', ''));
        $agendamento = $this->detalhePorCodigo($codigo);

        if (!$agendamento) {
            $this->responderConsulta(false, 'Agendamento nao encontrado.', $codigo);
        }

        if (!in_array($agendamento['status'], ['pendente', 'confirmado'], true)) {
            $this->responderConsulta(false, 'Este agendamento nao pode mais ser alterado.', $codigo);
        }

        if (!$this->contatoConfere($agendamento, $contato)) {
            $this->responderConsulta(false, 'O contato informado nao corresponde ao cadastro do agendamento.', $codigo);
        }

        Database::insert('historico_agendamentos', [
            'agendamento_id' => (int) $agendamento['id'],
            'usuario_id' => null,
            'acao' => 'solicitacao_alteracao',
            'detalhes' => $mensagem !== '' ? $mensagem : 'Cliente solicitou alteracao de horario pelo site',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $numeroSalao = (string) setting('whatsapp_numero_salao', '');
        if ($numeroSalao !== '') {
            $texto = "Solicitacao de alteracao de horario\nCliente: {$agendamento['cliente_nome']}\nAgendamento: #{$agendamento['codigo']}\nData atual: " . date_br($agendamento['data']) . ' as ' . hora_br($agendamento['hora_inicio']) . "\nMensagem: " . ($mensagem ?: 'sem detalhes');
            WhatsAppService::send($numeroSalao, $texto, 'solicitacao_alteracao', (int) $agendamento['id']);
        }

        $this->responderConsulta(true, 'Solicitacao registrada! Nossa equipe entrara em contato para confirmar a alteracao.', $codigo);
    }

    private function responderConsulta(bool $ok, string $message, string $codigo): never
    {
        if (Request::wantsJson()) {
            $this->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }

        flash($ok ? 'success' : 'danger', $message);
        $this->redirect('consultar?codigo=' . urlencode($codigo));
    }

    private function findOrCreateCliente(array $data): int
    {
        $email = trim((string) ($data['email'] ?? ''));
        $whatsappDigits = only_digits((string) $data['whatsapp']);
        $telefoneDigits = only_digits((string) $data['telefone']);

        $cliente = Database::fetch(
            "SELECT id FROM clientes
              WHERE REPLACE(REPLACE(REPLACE(REPLACE(whatsapp,'(',''),')',''),'-',''),' ','') = ?
                 OR REPLACE(REPLACE(REPLACE(REPLACE(telefone,'(',''),')',''),'-',''),' ','') = ?
                 OR (email IS NOT NULL AND email <> '' AND email = ?)
              LIMIT 1",
            [$whatsappDigits, $telefoneDigits, $email]
        );

        if ($cliente) {
            return (int) $cliente['id'];
        }

        $ultimo = (int) Database::fetchColumn('SELECT COALESCE(MAX(id),0) FROM clientes');
        $codigo = 'CLI' . str_pad((string) ($ultimo + 1), 4, '0', STR_PAD_LEFT);
        while (Database::fetch('SELECT id FROM clientes WHERE codigo = ?', [$codigo])) {
            $ultimo++;
            $codigo = 'CLI' . str_pad((string) ($ultimo + 1), 4, '0', STR_PAD_LEFT);
        }

        return Database::insert('clientes', [
            'codigo' => $codigo,
            'nome' => trim((string) $data['nome']),
            'telefone' => trim((string) $data['telefone']),
            'whatsapp' => trim((string) $data['whatsapp']),
            'email' => $email !== '' ? $email : null,
            'consentimento_lgpd' => 1,
            'ativo' => 1,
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

    private function detalhe(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
                    c.email AS cliente_email, s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.id = ?',
            [$id]
        );
    }

    private function detalhePorCodigo(string $codigo): ?array
    {
        return Database::fetch(
            'SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
                    c.email AS cliente_email, s.nome AS servico_nome, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.codigo = ?',
            [$codigo]
        );
    }

    private function contatoConfere(array $agendamento, string $contato): bool
    {
        if ($contato === '') {
            return false;
        }
        if (filter_var($contato, FILTER_VALIDATE_EMAIL)) {
            return strcasecmp($contato, (string) $agendamento['cliente_email']) === 0;
        }
        $digits = only_digits($contato);
        return $digits !== ''
            && ($digits === only_digits((string) $agendamento['cliente_whatsapp']) || $digits === only_digits((string) $agendamento['cliente_telefone']));
    }
}
