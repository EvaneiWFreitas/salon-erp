<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Router;

/**
 * Paginas publicas do site do salao.
 */
class SiteController extends Controller
{
    public function home(): void
    {
        $categorias = Database::fetchAll('SELECT * FROM categorias_servicos WHERE ativo = 1 ORDER BY nome');
        $servicos = Database::fetchAll(
            'SELECT s.*, c.nome AS categoria_nome
               FROM servicos s
               LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
              WHERE s.ativo = 1
              ORDER BY c.nome, s.nome'
        );
        $profissionais = $this->profissionaisComServicos();
        $depoimentos = Database::fetchAll('SELECT * FROM depoimentos WHERE aprovado = 1 ORDER BY created_at DESC LIMIT 6');
        $galeria = Database::fetchAll('SELECT * FROM galeria WHERE ativo = 1 ORDER BY ordem, id');
        $carrossel = Database::fetchAll('SELECT * FROM carrossel WHERE ativo = 1 ORDER BY ordem, id');
        $heroFundos = Database::fetchAll('SELECT * FROM hero_backgrounds WHERE ativo = 1 ORDER BY ordem, id');
        $horarios = Database::fetchAll('SELECT * FROM horarios_funcionamento ORDER BY dia_semana');

        $this->view('site/home', [
            'titulo' => setting('salon_nome', 'Salao de Beleza'),
            'categorias' => $categorias,
            'servicos' => $servicos,
            'profissionais' => $profissionais,
            'depoimentos' => $depoimentos,
            'galeria' => $galeria,
            'carrossel' => $carrossel,
            'heroFundos' => $heroFundos,
            'horarios' => $horarios,
        ], 'site');
    }

    public function servicos(): void
    {
        $categorias = Database::fetchAll('SELECT * FROM categorias_servicos WHERE ativo = 1 ORDER BY nome');
        $servicos = Database::fetchAll(
            'SELECT s.*, c.nome AS categoria_nome
               FROM servicos s
               LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
              WHERE s.ativo = 1
              ORDER BY c.nome, s.nome'
        );

        $this->view('site/servicos', [
            'titulo' => 'Servicos e Precos',
            'categorias' => $categorias,
            'servicos' => $servicos,
        ], 'site');
    }

    public function profissionais(): void
    {
        $this->view('site/profissionais', [
            'titulo' => 'Nossa Equipe',
            'profissionais' => $this->profissionaisComServicos(),
        ], 'site');
    }

    public function galeria(): void
    {
        $this->view('site/galeria', [
            'titulo' => 'Galeria',
            'galeria' => Database::fetchAll('SELECT * FROM galeria WHERE ativo = 1 ORDER BY ordem, id'),
        ], 'site');
    }

    public function contato(): void
    {
        $this->view('site/contato', [
            'titulo' => 'Contato',
            'horarios' => Database::fetchAll('SELECT * FROM horarios_funcionamento ORDER BY dia_semana'),
        ], 'site');
    }

    public function privacidade(): void
    {
        $this->view('site/privacidade', ['titulo' => 'Politica de Privacidade'], 'site');
    }

    public function agendamento(): void
    {
        if (setting('agendamento_online_ativo', '1') !== '1') {
            flash('warning', 'O agendamento online esta temporariamente desativado. Fale conosco pelo WhatsApp.');
            $this->redirect('/');
        }

        $categorias = Database::fetchAll('SELECT * FROM categorias_servicos WHERE ativo = 1 ORDER BY nome');
        $servicos = Database::fetchAll(
            'SELECT s.*, c.nome AS categoria_nome
               FROM servicos s
               LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
              WHERE s.ativo = 1
              ORDER BY s.nome'
        );

        $this->view('site/agendamento', [
            'titulo' => 'Agende seu Horario',
            'categorias' => $categorias,
            'servicos' => $servicos,
        ], 'site');
    }

    public function confirmacao(string $codigo): void
    {
        $agendamento = $this->buscarPorCodigo($codigo);
        if (!$agendamento) {
            Router::abort(404, 'Agendamento nao encontrado.');
        }

        $this->view('site/confirmacao', [
            'titulo' => 'Agendamento Confirmado',
            'agendamento' => $agendamento,
        ], 'site');
    }

    public function consultar(): void
    {
        $codigo = trim((string) ($_GET['codigo'] ?? ''));
        $agendamento = $codigo !== '' ? $this->buscarPorCodigo($codigo) : null;

        $this->view('site/consultar', [
            'titulo' => 'Consultar Agendamento',
            'codigo' => $codigo,
            'agendamento' => $agendamento,
        ], 'site');
    }

    private function buscarPorCodigo(string $codigo): ?array
    {
        return Database::fetch(
            'SELECT a.*, c.nome AS cliente_nome, c.telefone AS cliente_telefone, c.whatsapp AS cliente_whatsapp,
                    c.email AS cliente_email, s.nome AS servico_nome, s.duracao_minutos, p.nome AS profissional_nome
               FROM agendamentos a
               INNER JOIN clientes c ON c.id = a.cliente_id
               INNER JOIN servicos s ON s.id = a.servico_id
               INNER JOIN profissionais p ON p.id = a.profissional_id
              WHERE a.codigo = ?',
            [strtoupper($codigo)]
        );
    }

    private function profissionaisComServicos(): array
    {
        return Database::fetchAll(
            "SELECT p.*, GROUP_CONCAT(s.nome ORDER BY s.nome SEPARATOR ', ') AS servicos
               FROM profissionais p
               LEFT JOIN profissional_servicos ps ON ps.profissional_id = p.id
               LEFT JOIN servicos s ON s.id = ps.servico_id
              WHERE p.ativo = 1
              GROUP BY p.id
              ORDER BY p.nome"
        );
    }
}
