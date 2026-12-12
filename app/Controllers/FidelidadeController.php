<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;

/**
 * Programa de fidelidade, cupons e campanhas.
 */
class FidelidadeController extends Controller
{
    public function index(): void
    {
        $clientes = Database::fetchAll(
            'SELECT id, codigo, nome, whatsapp, pontos_fidelidade, vip
               FROM clientes WHERE ativo = 1 ORDER BY pontos_fidelidade DESC, nome LIMIT 200'
        );

        $movimentacoes = Database::fetchAll(
            'SELECT f.*, c.nome AS cliente_nome FROM fidelidade f
               INNER JOIN clientes c ON c.id = f.cliente_id
              ORDER BY f.data DESC, f.id DESC LIMIT 50'
        );

        $aniversariantes = Database::fetchAll(
            'SELECT id, nome, whatsapp, data_nascimento, pontos_fidelidade
               FROM clientes WHERE ativo = 1 AND MONTH(data_nascimento) = ? ORDER BY DAY(data_nascimento)',
            [(int) date('m')]
        );

        $resumo = Database::fetch(
            "SELECT (SELECT COALESCE(SUM(pontos_fidelidade),0) FROM clientes WHERE ativo = 1) AS pontos_ativos,
                    (SELECT COUNT(*) FROM clientes WHERE vip = 1 AND ativo = 1) AS vips,
                    (SELECT COUNT(*) FROM cupons WHERE ativo = 1) AS cupons_ativos"
        );

        $this->view('admin/fidelidade/index', [
            'titulo' => 'Fidelidade e Campanhas',
            'clientes' => $clientes,
            'movimentacoes' => $movimentacoes,
            'aniversariantes' => $aniversariantes,
            'resumo' => $resumo,
            'cupons' => Database::fetchAll('SELECT * FROM cupons ORDER BY ativo DESC, id DESC LIMIT 10'),
        ], 'admin');
    }

    public function adicionarPontos(): void
    {
        $clienteId = (int) Request::input('cliente_id', 0);
        $pontos = (int) Request::input('pontos', 0);
        $tipo = Request::input('tipo') === 'debito' ? 'debito' : 'credito';
        $descricao = trim((string) Request::input('descricao', ''));

        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$clienteId]);
        if (!$cliente || $pontos <= 0) {
            flash('danger', 'Informe cliente e quantidade de pontos.');
            $this->redirect('admin/fidelidade');
        }

        if ($tipo === 'debito' && $pontos > (int) $cliente['pontos_fidelidade']) {
            flash('danger', 'O cliente nao possui pontos suficientes.');
            $this->redirect('admin/fidelidade');
        }

        Database::transaction(function () use ($cliente, $pontos, $tipo, $descricao) {
            $novoSaldo = $tipo === 'credito'
                ? (int) $cliente['pontos_fidelidade'] + $pontos
                : (int) $cliente['pontos_fidelidade'] - $pontos;

            Database::update('clientes', ['pontos_fidelidade' => $novoSaldo], 'id = :id', ['id' => (int) $cliente['id']]);
            Database::insert('fidelidade', [
                'cliente_id' => (int) $cliente['id'],
                'pontos' => $tipo === 'credito' ? $pontos : -$pontos,
                'tipo' => $tipo,
                'descricao' => $descricao ?: 'Ajuste manual de pontos',
                'data' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        Audit::log($tipo, 'fidelidade', $pontos . ' pontos para cliente #' . $clienteId);
        flash('success', 'Pontos atualizados com sucesso.');
        $this->redirect('admin/fidelidade');
    }

    public function resgatar(): void
    {
        $clienteId = (int) Request::input('cliente_id', 0);
        $cliente = Database::fetch('SELECT * FROM clientes WHERE id = ?', [$clienteId]);
        $minimo = (int) setting('fidelidade_resgate_minimo', 100);
        $valorCupom = (float) setting('fidelidade_valor_resgate', 10);

        if (!$cliente) {
            flash('danger', 'Cliente nao encontrado.');
            $this->redirect('admin/fidelidade');
        }
        if ((int) $cliente['pontos_fidelidade'] < $minimo) {
            flash('danger', 'O cliente precisa de no minimo ' . $minimo . ' pontos para resgatar.');
            $this->redirect('admin/fidelidade');
        }

        $codigo = $this->gerarCodigoCupom();

        Database::transaction(function () use ($cliente, $minimo, $valorCupom, $codigo) {
            Database::update('clientes', [
                'pontos_fidelidade' => (int) $cliente['pontos_fidelidade'] - $minimo,
            ], 'id = :id', ['id' => (int) $cliente['id']]);

            Database::insert('fidelidade', [
                'cliente_id' => (int) $cliente['id'],
                'pontos' => -$minimo,
                'tipo' => 'resgate',
                'descricao' => 'Resgate de pontos. Cupom gerado: ' . $codigo,
                'data' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            Database::insert('cupons', [
                'codigo' => $codigo,
                'tipo' => 'fixo',
                'valor' => $valorCupom,
                'validade' => date('Y-m-d', strtotime('+30 days')),
                'uso_maximo' => 1,
                'usos' => 0,
                'ativo' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        Audit::log('resgate', 'fidelidade', 'Resgate de ' . $minimo . ' pontos do cliente #' . $clienteId);
        flash('success', 'Resgate realizado! Cupom ' . $codigo . ' no valor de ' . money($valorCupom) . ' valido por 30 dias.');
        $this->redirect('admin/fidelidade');
    }

    public function cupons(): void
    {
        $this->view('admin/fidelidade/cupons', [
            'titulo' => 'Cupons e Promocoes',
            'cupons' => Database::fetchAll('SELECT * FROM cupons ORDER BY id DESC'),
        ], 'admin');
    }

    public function storeCupom(): void
    {
        $codigo = strtoupper(trim((string) Request::input('codigo', '')));
        $tipo = Request::input('tipo') === 'fixo' ? 'fixo' : 'percentual';
        $valor = (float) str_replace(',', '.', (string) Request::input('valor', '0'));
        $validade = Request::input('validade') ?: null;
        $usoMaximo = (int) Request::input('uso_maximo', 0);

        if ($codigo === '' || $valor <= 0) {
            flash('danger', 'Informe codigo e valor do cupom.');
            $this->redirect('admin/fidelidade/cupons');
        }

        if (Database::fetch('SELECT id FROM cupons WHERE codigo = ?', [$codigo])) {
            flash('danger', 'Ja existe um cupom com este codigo.');
            $this->redirect('admin/fidelidade/cupons');
        }

        Database::insert('cupons', [
            'codigo' => $codigo,
            'tipo' => $tipo,
            'valor' => $valor,
            'validade' => $validade,
            'uso_maximo' => $usoMaximo,
            'usos' => 0,
            'ativo' => 1,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        Audit::log('criar', 'fidelidade', 'Cupom ' . $codigo . ' criado');
        flash('success', 'Cupom cadastrado.');
        $this->redirect('admin/fidelidade/cupons');
    }

    public function alternarCupom(string $id): void
    {
        $cupom = Database::fetch('SELECT * FROM cupons WHERE id = ?', [(int) $id]);
        if (!$cupom) {
            flash('danger', 'Cupom nao encontrado.');
            $this->redirect('admin/fidelidade/cupons');
        }
        Database::update('cupons', ['ativo' => $cupom['ativo'] ? 0 : 1], 'id = :id', ['id' => (int) $id]);
        Audit::log('alternar', 'fidelidade', 'Cupom #' . $id . ' alterado');
        flash('success', 'Status do cupom atualizado.');
        $this->redirect('admin/fidelidade/cupons');
    }

    public function excluirCupom(string $id): void
    {
        Database::delete('cupons', 'id = ?', [(int) $id]);
        Audit::log('excluir', 'fidelidade', 'Cupom #' . $id . ' excluido');
        flash('success', 'Cupom excluido.');
        $this->redirect('admin/fidelidade/cupons');
    }

    private function gerarCodigoCupom(): string
    {
        do {
            $codigo = 'PTS' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        } while (Database::fetch('SELECT id FROM cupons WHERE codigo = ?', [$codigo]));
        return $codigo;
    }
}
