<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Services\BackupService;
use App\Services\WhatsAppService;

/**
 * Configuracoes do sistema, integracao WhatsApp, backups e logs de auditoria.
 */
class ConfiguracaoController extends Controller
{
    private array $grupos = [
        'geral' => [
            'salon_nome', 'salon_slogan', 'salon_cnpj', 'salon_telefone', 'salon_whatsapp',
            'salon_email', 'salon_instagram', 'salon_facebook', 'salon_cep', 'salon_endereco',
            'salon_numero', 'salon_bairro', 'salon_cidade', 'salon_estado', 'salon_sobre',
            'salon_hero_titulo', 'salon_hero_subtitulo', 'salon_mapa', 'moeda',
        ],
        'agendamento' => [
            'agendamento_online_ativo', 'agendamento_intervalo', 'agendamento_antecedencia_minima_horas',
            'agendamento_antecedencia_maxima_dias', 'agendamento_confirmacao_automatica',
            'politica_cancelamento_horas', 'politica_cancelamento_texto',
        ],
        'fidelidade' => [
            'fidelidade_pontos_por_real', 'fidelidade_resgate_minimo', 'fidelidade_valor_resgate',
        ],
        'lgpd' => ['lgpd_texto'],
    ];

    private array $booleanos = [
        'agendamento_online_ativo',
        'agendamento_confirmacao_automatica',
    ];

    public function index(): void
    {
        $this->view('admin/configuracoes/index', [
            'titulo' => 'Configuracoes',
            'cfg' => settings(),
            'backups' => BackupService::list(),
        ], 'admin');
    }

    public function salvar(): void
    {
        $grupo = (string) Request::input('_grupo', 'geral');
        if (!isset($this->grupos[$grupo])) {
            flash('danger', 'Grupo de configuracao invalido.');
            $this->redirect('admin/configuracoes');
        }

        foreach ($this->grupos[$grupo] as $chave) {
            if (in_array($chave, $this->booleanos, true)) {
                $valor = Request::input($chave) ? '1' : '0';
            } else {
                $valor = (string) Request::input($chave, '');
            }
            $this->upsert($chave, $valor, $grupo);
        }

        if ($grupo === 'geral') {
            $logo = Request::file('salon_logo');
            if ($logo && ($logo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    $anterior = (string) setting('salon_logo', '');
                    $path = upload_file($logo, 'config');
                    if ($path !== null) {
                        if ($anterior !== '') {
                            delete_upload($anterior);
                        }
                        $this->upsert('salon_logo', $path, 'geral');
                    }
                } catch (\Throwable $e) {
                    flash('danger', 'Falha no upload do logotipo: ' . $e->getMessage());
                    $this->redirect('admin/configuracoes');
                }
            }
        }

        Audit::log('editar', 'configuracoes', 'Grupo de configuracoes "' . $grupo . '" atualizado');
        flash('success', 'Configuracoes salvas com sucesso.');
        $this->redirect('admin/configuracoes#tab-' . $grupo);
    }

    public function alterarSenha(): void
    {
        $atual = (string) Request::input('senha_atual', '');
        $nova = (string) Request::input('senha_nova', '');
        $confirmacao = (string) Request::input('senha_confirmacao', '');

        $user = Auth::user();
        if (!$user || !password_verify($atual, (string) $user['senha'])) {
            flash('danger', 'A senha atual informada esta incorreta.');
            $this->redirect('admin/configuracoes#tab-seguranca');
        }

        if (strlen($nova) < 6) {
            flash('danger', 'A nova senha deve ter pelo menos 6 caracteres.');
            $this->redirect('admin/configuracoes#tab-seguranca');
        }

        if ($nova !== $confirmacao) {
            flash('danger', 'A confirmacao da nova senha nao confere.');
            $this->redirect('admin/configuracoes#tab-seguranca');
        }

        Database::update('usuarios', [
            'senha' => password_hash($nova, PASSWORD_DEFAULT),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = :id', ['id' => (int) $user['id']]);

        Audit::log('alterar_senha', 'usuarios', 'Usuario #' . $user['id'] . ' alterou a propria senha');
        flash('success', 'Senha alterada com sucesso.');
        $this->redirect('admin/configuracoes#tab-seguranca');
    }

    public function identidade(): void
    {
        $this->view('admin/configuracoes/identidade', [
            'titulo' => 'Identidade Visual',
            'cfg' => settings(),
        ], 'admin');
    }

    public function salvarIdentidade(): void
    {
        $campos = [
            'salon_logo' => 'Logotipo',
            'salon_favicon' => 'Icone do navegador',
        ];

        $enviados = [];
        foreach ($campos as $campo => $rotulo) {
            $arquivo = Request::file($campo);
            if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            try {
                $anterior = (string) setting($campo, '');
                $path = upload_file($arquivo, 'config');
                if ($path !== null) {
                    if ($anterior !== '') {
                        delete_upload($anterior);
                    }
                    $this->upsert($campo, $path, 'geral');
                    $enviados[] = $rotulo;
                }
            } catch (\Throwable $e) {
                flash('danger', 'Falha no upload de "' . $rotulo . '": ' . $e->getMessage());
                $this->redirect('admin/configuracoes/identidade');
            }
        }

        if ($enviados === []) {
            flash('warning', 'Selecione uma imagem para enviar.');
            $this->redirect('admin/configuracoes/identidade');
        }

        Audit::log('editar', 'configuracoes', 'Identidade visual atualizada: ' . implode(', ', $enviados));
        flash('success', 'Identidade visual atualizada com sucesso.');
        $this->redirect('admin/configuracoes/identidade');
    }

    public function removerIdentidade(): void
    {
        $campo = (string) Request::input('campo', '');
        if (!in_array($campo, ['salon_logo', 'salon_favicon'], true)) {
            flash('danger', 'Item de identidade visual invalido.');
            $this->redirect('admin/configuracoes/identidade');
        }

        $atual = (string) setting($campo, '');
        if ($atual !== '') {
            delete_upload($atual);
            $this->upsert($campo, '', 'geral');
        }

        Audit::log('excluir', 'configuracoes', 'Identidade visual removida: ' . $campo);
        flash('success', 'Imagem removida com sucesso.');
        $this->redirect('admin/configuracoes/identidade');
    }

    public function whatsapp(): void
    {
        $notificacoes = Database::fetchAll(
            'SELECT n.*, a.codigo AS agendamento_codigo
               FROM notificacoes n
               LEFT JOIN agendamentos a ON a.id = n.agendamento_id
              ORDER BY n.id DESC
              LIMIT 10'
        );

        $this->view('admin/configuracoes/whatsapp', [
            'titulo' => 'Integracao WhatsApp',
            'cfg' => settings(),
            'configurado' => WhatsAppService::isConfigured(),
            'notificacoes' => $notificacoes,
        ], 'admin');
    }

    public function salvarWhatsapp(): void
    {
        $chaves = [
            'whatsapp_numero_salao', 'whatsapp_phone_id', 'whatsapp_api_version',
            'whatsapp_msg_novo', 'whatsapp_msg_cliente', 'whatsapp_msg_confirmado',
            'whatsapp_msg_cancelado', 'whatsapp_msg_alterado', 'whatsapp_msg_lembrete',
        ];

        foreach ($chaves as $chave) {
            $valor = trim((string) Request::input($chave, ''));
            $this->upsert($chave, $valor, 'whatsapp');
        }

        $this->upsert('whatsapp_ativo', Request::input('whatsapp_ativo') ? '1' : '0', 'whatsapp');
        $this->upsert('whatsapp_notificar_cliente', Request::input('whatsapp_notificar_cliente') ? '1' : '0', 'whatsapp');

        $token = (string) Request::input('whatsapp_token', '');
        if ($token !== '') {
            $this->upsert('whatsapp_token', $token, 'whatsapp');
        }

        Audit::log('editar', 'configuracoes', 'Configuracoes do WhatsApp atualizadas');
        flash('success', 'Configuracoes do WhatsApp salvas.');
        $this->redirect('admin/configuracoes/whatsapp');
    }

    public function testarWhatsapp(): void
    {
        $numero = trim((string) Request::input('numero', ''));
        if ($numero === '') {
            $numero = (string) setting('whatsapp_numero_salao', '');
        }

        if (WhatsAppService::normalizePhone($numero) === '') {
            flash('danger', 'Informe um numero de WhatsApp valido para o teste.');
            $this->redirect('admin/configuracoes/whatsapp');
        }

        $mensagem = 'Teste de integracao do ' . setting('salon_nome', 'salao')
            . ' realizado em ' . date('d/m/Y H:i') . '. Se voce recebeu esta mensagem, a API esta funcionando.';

        $resultado = WhatsAppService::send($numero, $mensagem, 'teste');
        Audit::log('testar', 'configuracoes', 'Teste de envio WhatsApp para ' . $numero . ' - ' . ($resultado['ok'] ? 'sucesso' : 'falha'));
        flash($resultado['ok'] ? 'success' : 'danger', $resultado['message']);
        $this->redirect('admin/configuracoes/whatsapp');
    }

    public function notificacoes(): void
    {
        $status = (string) ($_GET['status'] ?? '');
        $where = [];
        $params = [];
        if (in_array($status, ['enviado', 'erro', 'nao_configurado'], true)) {
            $where[] = 'n.status = ?';
            $params[] = $status;
        }

        $sql = 'SELECT n.*, a.codigo AS agendamento_codigo
                  FROM notificacoes n
                  LEFT JOIN agendamentos a ON a.id = n.agendamento_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY n.id DESC LIMIT 300';

        $this->view('admin/configuracoes/notificacoes', [
            'titulo' => 'Notificacoes WhatsApp',
            'notificacoes' => Database::fetchAll($sql, $params),
            'filtroStatus' => $status,
        ], 'admin');
    }

    public function horarios(): void
    {
        $this->view('admin/configuracoes/horarios', [
            'titulo' => 'Horarios de Funcionamento',
            'horarios' => Database::fetchAll('SELECT * FROM horarios_funcionamento ORDER BY dia_semana'),
        ], 'admin');
    }

    public function salvarHorarios(): void
    {
        $abre = (array) Request::input('abre', []);
        $fecha = (array) Request::input('fecha', []);
        $ativo = (array) Request::input('ativo', []);

        $registros = [];
        for ($dia = 0; $dia <= 6; $dia++) {
            $a = $this->normalizarHora((string) ($abre[$dia] ?? '09:00'));
            $f = $this->normalizarHora((string) ($fecha[$dia] ?? '18:00'));
            if ($a === null || $f === null) {
                flash('danger', 'Informe horarios validos para ' . dia_semana_nome($dia) . '.');
                $this->back();
            }
            $estaAtivo = isset($ativo[$dia]) ? 1 : 0;
            if ($estaAtivo && strcmp($a, $f) >= 0) {
                flash('danger', 'No dia ' . dia_semana_nome($dia) . ', a abertura deve ser anterior ao fechamento.');
                $this->back();
            }
            $registros[$dia] = ['abre' => $a, 'fecha' => $f, 'ativo' => $estaAtivo];
        }

        Database::transaction(function () use ($registros) {
            foreach ($registros as $dia => $dados) {
                $existe = Database::fetch('SELECT id FROM horarios_funcionamento WHERE dia_semana = ?', [(int) $dia]);
                if ($existe) {
                    Database::update('horarios_funcionamento', $dados, 'id = :id', ['id' => (int) $existe['id']]);
                } else {
                    Database::insert('horarios_funcionamento', ['dia_semana' => (int) $dia] + $dados);
                }
            }
        });

        Audit::log('editar', 'configuracoes', 'Horarios de funcionamento atualizados');
        flash('success', 'Horarios de funcionamento atualizados.');
        $this->redirect('admin/configuracoes/horarios');
    }

    private function normalizarHora(string $valor): ?string
    {
        if (!preg_match('/^(\d{2}):(\d{2})$/', trim($valor), $m)) {
            return null;
        }
        $hora = (int) $m[1];
        $minuto = (int) $m[2];
        if ($hora > 23 || $minuto > 59) {
            return null;
        }
        return sprintf('%02d:%02d:00', $hora, $minuto);
    }

    public function logs(): void
    {
        $where = [];
        $params = [];
        $busca = trim((string) ($_GET['q'] ?? ''));
        $modulo = trim((string) ($_GET['modulo'] ?? ''));
        $dataInicio = (string) ($_GET['inicio'] ?? '');
        $dataFim = (string) ($_GET['fim'] ?? '');

        if ($busca !== '') {
            $where[] = '(l.detalhes LIKE ? OR l.acao LIKE ?)';
            $params[] = '%' . $busca . '%';
            $params[] = '%' . $busca . '%';
        }
        if ($modulo !== '') {
            $where[] = 'l.modulo = ?';
            $params[] = $modulo;
        }
        if ($dataInicio !== '') {
            $where[] = 'DATE(l.created_at) >= ?';
            $params[] = $dataInicio;
        }
        if ($dataFim !== '') {
            $where[] = 'DATE(l.created_at) <= ?';
            $params[] = $dataFim;
        }

        $sql = 'SELECT l.*, u.nome AS usuario_nome
                  FROM logs_sistema l
                  LEFT JOIN usuarios u ON u.id = l.usuario_id'
            . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY l.id DESC LIMIT 300';

        $this->view('admin/configuracoes/logs', [
            'titulo' => 'Logs do Sistema',
            'logs' => Database::fetchAll($sql, $params),
            'modulos' => Database::fetchAll('SELECT DISTINCT modulo FROM logs_sistema ORDER BY modulo'),
            'filtros' => [
                'q' => $busca,
                'modulo' => $modulo,
                'inicio' => $dataInicio,
                'fim' => $dataFim,
            ],
        ], 'admin');
    }

    public function backup(): void
    {
        try {
            $resultado = BackupService::create();
            Audit::log('backup', 'configuracoes', 'Backup gerado: ' . $resultado['arquivo']);
            flash('success', 'Backup "' . $resultado['arquivo'] . '" gerado com sucesso.');
        } catch (\Throwable $e) {
            flash('danger', 'Falha ao gerar backup: ' . $e->getMessage());
        }
        $this->redirect('admin/configuracoes#tab-backup');
    }

    public function downloadBackup(string $file): never
    {
        $path = BackupService::path($file);
        if ($path === null) {
            http_response_code(404);
            exit('Backup nao encontrado.');
        }

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }

    public function excluirBackup(string $file): void
    {
        if (BackupService::delete($file)) {
            Audit::log('excluir', 'configuracoes', 'Backup removido: ' . $file);
            flash('success', 'Backup removido.');
        } else {
            flash('danger', 'Nao foi possivel remover o backup.');
        }
        $this->redirect('admin/configuracoes#tab-backup');
    }

    private function upsert(string $chave, string $valor, string $grupo): void
    {
        Database::query(
            'INSERT INTO configuracoes (chave, valor, grupo, updated_at) VALUES (?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), grupo = VALUES(grupo), updated_at = NOW()',
            [$chave, $valor, $grupo]
        );
    }
}
