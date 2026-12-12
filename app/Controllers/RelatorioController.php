<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Pdf;
use App\Core\Request;

/**
 * Relatorios gerenciais com exportacao em CSV (Excel) e PDF.
 */
class RelatorioController extends Controller
{
    private array $tipos = [
        'agendamentos' => 'Agendamentos por periodo',
        'atendimentos' => 'Atendimentos realizados',
        'clientes' => 'Clientes cadastrados',
        'faturamento' => 'Faturamento diario',
        'despesas' => 'Despesas',
        'comissoes' => 'Comissoes',
        'estoque' => 'Estoque atual',
        'profissionais' => 'Desempenho dos profissionais',
        'servicos' => 'Servicos mais vendidos',
        'vendas' => 'Vendas de produtos',
        'compras' => 'Compras de fornecedores',
        'resumo' => 'Resumo executivo',
    ];

    public function index(): void
    {
        $this->view('admin/relatorios/index', [
            'titulo' => 'Relatorios Gerenciais',
            'tipos' => $this->tipos,
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais ORDER BY nome'),
        ], 'admin');
    }

    public function gerar(): void
    {
        $tipo = (string) ($_GET['tipo'] ?? 'agendamentos');
        if (!isset($this->tipos[$tipo])) {
            $tipo = 'agendamentos';
        }

        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));
        $profissionalId = (int) ($_GET['profissional_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');

        $relatorio = $this->construir($tipo, $inicio, $fim, $profissionalId, $status);

        $this->view('admin/relatorios/resultado', [
            'titulo' => $relatorio['titulo'],
            'relatorio' => $relatorio,
            'tipos' => $this->tipos,
            'filtros' => [
                'tipo' => $tipo,
                'inicio' => $inicio,
                'fim' => $fim,
                'profissional_id' => $profissionalId,
                'status' => $status,
            ],
            'profissionais' => Database::fetchAll('SELECT id, nome FROM profissionais ORDER BY nome'),
        ], 'admin');
    }

    public function exportar(): void
    {
        $tipo = (string) ($_GET['tipo'] ?? 'agendamentos');
        if (!isset($this->tipos[$tipo])) {
            $tipo = 'agendamentos';
        }
        $inicio = (string) ($_GET['inicio'] ?? date('Y-m-01'));
        $fim = (string) ($_GET['fim'] ?? date('Y-m-t'));
        $profissionalId = (int) ($_GET['profissional_id'] ?? 0);
        $status = (string) ($_GET['status'] ?? '');
        $formato = (string) ($_GET['formato'] ?? 'csv');

        $relatorio = $this->construir($tipo, $inicio, $fim, $profissionalId, $status);
        $nomeArquivo = 'relatorio_' . $tipo . '_' . date('Ymd_His');

        if ($formato === 'pdf') {
            $pdf = new Pdf($relatorio['titulo'], 'Periodo de ' . date_br($inicio) . ' a ' . date_br($fim));
            $headers = array_column($relatorio['colunas'], 'label');
            $widths = $this->larguras(count($headers));
            $rows = [];
            foreach ($relatorio['linhas'] as $linha) {
                $row = [];
                foreach ($relatorio['colunas'] as $coluna) {
                    $row[] = $this->formatar($coluna, $linha[$coluna['key']] ?? '');
                }
                $rows[] = $row;
            }
            $pdf->table($headers, $rows, $widths);
            if ($relatorio['totais'] !== []) {
                $pdf->paragraph('Totais: ' . implode(' | ', $relatorio['totais']));
            }
            $pdf->output($nomeArquivo . '.pdf');
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $nomeArquivo . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        fputcsv($out, array_column($relatorio['colunas'], 'label'), ';');
        foreach ($relatorio['linhas'] as $linha) {
            $row = [];
            foreach ($relatorio['colunas'] as $coluna) {
                $row[] = $this->formatar($coluna, $linha[$coluna['key']] ?? '');
            }
            fputcsv($out, $row, ';');
        }
        fclose($out);
        exit;
    }

    private function larguras(int $total): array
    {
        $total = max(1, $total);
        $largura = (int) floor(515 / $total);
        return array_fill(0, $total, $largura);
    }

    private function formatar(array $coluna, mixed $valor): string
    {
        if (($coluna['tipo'] ?? '') === 'money') {
            return number_format((float) $valor, 2, ',', '.');
        }
        if (($coluna['tipo'] ?? '') === 'date') {
            return date_br((string) $valor);
        }
        if (($coluna['tipo'] ?? '') === 'datetime') {
            return datetime_br((string) $valor);
        }
        return (string) $valor;
    }

    private function construir(string $tipo, string $inicio, string $fim, int $profissionalId, string $status): array
    {
        $colunas = [];
        $linhas = [];
        $totais = [];

        switch ($tipo) {
            case 'atendimentos':
                $where = ['DATE(at.data) BETWEEN ? AND ?'];
                $params = [$inicio, $fim];
                if ($profissionalId > 0) {
                    $where[] = 'at.profissional_id = ?';
                    $params[] = $profissionalId;
                }
                $linhas = Database::fetchAll(
                    'SELECT DATE(at.data) AS data, c.nome AS cliente, p.nome AS profesional,
                            COALESCE(s.nome, "-") AS servico, at.valor_servicos, at.desconto, at.total
                       FROM atendimentos at
                       INNER JOIN clientes c ON c.id = at.cliente_id
                       INNER JOIN profissionais p ON p.id = at.profissional_id
                       LEFT JOIN agendamentos a ON a.id = at.agendamento_id
                       LEFT JOIN servicos s ON s.id = a.servico_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY at.data DESC',
                    $params
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Cliente', 'key' => 'cliente'],
                    ['label' => 'Profissional', 'key' => 'profissional'],
                    ['label' => 'Servico', 'key' => 'servico'],
                    ['label' => 'Servicos', 'key' => 'valor_servicos', 'tipo' => 'money'],
                    ['label' => 'Desconto', 'key' => 'desconto', 'tipo' => 'money'],
                    ['label' => 'Total', 'key' => 'total', 'tipo' => 'money'],
                ];
                $totais = [
                    'Servicos: ' . money(array_sum(array_column($linhas, 'valor_servicos'))),
                    'Descontos: ' . money(array_sum(array_column($linhas, 'desconto'))),
                    'Total: ' . money(array_sum(array_column($linhas, 'total'))),
                ];
                break;

            case 'clientes':
                $linhas = Database::fetchAll(
                    'SELECT c.codigo, c.nome, c.telefone, c.email, c.pontos_fidelidade,
                            (SELECT COUNT(*) FROM agendamentos a WHERE a.cliente_id = c.id AND a.status = "concluido") AS atendimentos,
                            (SELECT COALESCE(SUM(pg.valor),0) FROM pagamentos pg
                               INNER JOIN atendimentos at ON at.id = pg.atendimento_id
                              WHERE at.cliente_id = c.id) AS total_gasto
                     FROM clientes c
                    WHERE DATE(c.created_at) BETWEEN ? AND ?
                    ORDER BY c.nome',
                    [$inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Codigo', 'key' => 'codigo'],
                    ['label' => 'Nome', 'key' => 'nome'],
                    ['label' => 'Telefone', 'key' => 'telefone'],
                    ['label' => 'E-mail', 'key' => 'email'],
                    ['label' => 'Atendimentos', 'key' => 'atendimentos'],
                    ['label' => 'Pontos', 'key' => 'pontos_fidelidade'],
                    ['label' => 'Total gasto', 'key' => 'total_gasto', 'tipo' => 'money'],
                ];
                $totais = ['Total gasto: ' . money(array_sum(array_column($linhas, 'total_gasto')))];
                break;

            case 'faturamento':
                $linhas = Database::fetchAll(
                    'SELECT DATE(data) AS data, COUNT(*) AS lancamentos, COALESCE(SUM(valor),0) AS total
                       FROM pagamentos
                      WHERE DATE(data) BETWEEN ? AND ?
                      GROUP BY DATE(data)
                      ORDER BY data DESC',
                    [$inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Lancamentos', 'key' => 'lancamentos'],
                    ['label' => 'Faturamento', 'key' => 'total', 'tipo' => 'money'],
                ];
                $totais = ['Faturamento: ' . money(array_sum(array_column($linhas, 'total')))];
                break;

            case 'despesas':
                $linhas = Database::fetchAll(
                    'SELECT data, descricao, categoria, forma_pagamento, valor FROM despesas
                      WHERE data BETWEEN ? AND ? ORDER BY data DESC',
                    [$inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Descricao', 'key' => 'descricao'],
                    ['label' => 'Categoria', 'key' => 'categoria'],
                    ['label' => 'Pagamento', 'key' => 'forma_pagamento'],
                    ['label' => 'Valor', 'key' => 'valor', 'tipo' => 'money'],
                ];
                $totais = ['Total de despesas: ' . money(array_sum(array_column($linhas, 'valor')))];
                break;

            case 'comissoes':
                $where = ['c.data BETWEEN ? AND ?'];
                $params = [$inicio, $fim];
                if ($profissionalId > 0) {
                    $where[] = 'c.profissional_id = ?';
                    $params[] = $profissionalId;
                }
                $linhas = Database::fetchAll(
                    'SELECT c.data, p.nome AS profissional, c.tipo, c.base_valor, c.percentual, c.valor, c.status
                       FROM comissoes c
                       INNER JOIN profissionais p ON p.id = c.profissional_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY c.data DESC',
                    $params
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Profissional', 'key' => 'profissional'],
                    ['label' => 'Tipo', 'key' => 'tipo'],
                    ['label' => 'Base', 'key' => 'base_valor', 'tipo' => 'money'],
                    ['label' => '%', 'key' => 'percentual'],
                    ['label' => 'Valor', 'key' => 'valor', 'tipo' => 'money'],
                    ['label' => 'Status', 'key' => 'status'],
                ];
                $totais = ['Total de comissoes: ' . money(array_sum(array_column($linhas, 'valor')))];
                break;

            case 'estoque':
                $linhas = Database::fetchAll(
                    'SELECT p.nome, COALESCE(c.nome, "-") AS categoria, p.estoque, p.estoque_minimo, p.custo, p.preco,
                            (p.estoque * p.custo) AS valor_estoque
                       FROM produtos p
                       LEFT JOIN categorias_produtos c ON c.id = p.categoria_id
                      WHERE p.ativo = 1
                      ORDER BY p.nome'
                );
                $colunas = [
                    ['label' => 'Produto', 'key' => 'nome'],
                    ['label' => 'Categoria', 'key' => 'categoria'],
                    ['label' => 'Estoque', 'key' => 'estoque'],
                    ['label' => 'Minimo', 'key' => 'estoque_minimo'],
                    ['label' => 'Custo', 'key' => 'custo', 'tipo' => 'money'],
                    ['label' => 'Preco', 'key' => 'preco', 'tipo' => 'money'],
                    ['label' => 'Valor estoque', 'key' => 'valor_estoque', 'tipo' => 'money'],
                ];
                $totais = ['Valor total em estoque (custo): ' . money(array_sum(array_column($linhas, 'valor_estoque')))];
                break;

            case 'profissionais':
                $linhas = Database::fetchAll(
                    'SELECT p.nome,
                            (SELECT COUNT(*) FROM atendimentos at WHERE at.profissional_id = p.id AND DATE(at.data) BETWEEN ? AND ?) AS atendimentos,
                            (SELECT COALESCE(SUM(at.valor_servicos),0) FROM atendimentos at WHERE at.profissional_id = p.id AND DATE(at.data) BETWEEN ? AND ?) AS receita,
                            (SELECT COALESCE(SUM(c.valor),0) FROM comissoes c WHERE c.profissional_id = p.id AND c.status = "paga" AND c.data BETWEEN ? AND ?) AS comissoes_pagas,
                            (SELECT COALESCE(SUM(c.valor),0) FROM comissoes c WHERE c.profissional_id = p.id AND c.status = "pendente" AND c.data BETWEEN ? AND ?) AS comissoes_pendentes
                       FROM profissionais p
                      ORDER BY receita DESC, p.nome',
                    [$inicio, $fim, $inicio, $fim, $inicio, $fim, $inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Profissional', 'key' => 'nome'],
                    ['label' => 'Atendimentos', 'key' => 'atendimentos'],
                    ['label' => 'Receita gerada', 'key' => 'receita', 'tipo' => 'money'],
                    ['label' => 'Comissoes pagas', 'key' => 'comissoes_pagas', 'tipo' => 'money'],
                    ['label' => 'Comissoes pendentes', 'key' => 'comissoes_pendentes', 'tipo' => 'money'],
                ];
                $totais = [
                    'Receita: ' . money(array_sum(array_column($linhas, 'receita'))),
                    'Comissoes pendentes: ' . money(array_sum(array_column($linhas, 'comissoes_pendentes'))),
                ];
                break;

            case 'servicos':
                $linhas = Database::fetchAll(
                    'SELECT s.nome, COALESCE(c.nome, "-") AS categoria,
                            COUNT(a.id) AS quantidade, COALESCE(SUM(a.valor),0) AS receita
                       FROM servicos s
                       LEFT JOIN categorias_servicos c ON c.id = s.categoria_id
                       LEFT JOIN agendamentos a ON a.servico_id = s.id AND a.status = "concluido" AND a.data BETWEEN ? AND ?
                      GROUP BY s.id, s.nome, c.nome
                      ORDER BY quantidade DESC, s.nome',
                    [$inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Servico', 'key' => 'nome'],
                    ['label' => 'Categoria', 'key' => 'categoria'],
                    ['label' => 'Quantidade', 'key' => 'quantidade'],
                    ['label' => 'Receita', 'key' => 'receita', 'tipo' => 'money'],
                ];
                $totais = ['Receita total: ' . money(array_sum(array_column($linhas, 'receita')))];
                break;

            case 'vendas':
                $linhas = Database::fetchAll(
                    'SELECT v.data, COALESCE(c.nome, "Consumidor final") AS cliente, v.total, v.forma_pagamento, v.status
                       FROM vendas v
                       LEFT JOIN clientes c ON c.id = v.cliente_id
                      WHERE DATE(v.data) BETWEEN ? AND ?
                      ORDER BY v.data DESC',
                    [$inicio, $fim]
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'datetime'],
                    ['label' => 'Cliente', 'key' => 'cliente'],
                    ['label' => 'Total', 'key' => 'total', 'tipo' => 'money'],
                    ['label' => 'Pagamento', 'key' => 'forma_pagamento'],
                    ['label' => 'Status', 'key' => 'status'],
                ];
                $totalVendido = 0.0;
                foreach ($linhas as $linhaVenda) {
                    if (($linhaVenda['status'] ?? '') !== 'cancelada') {
                        $totalVendido += (float) $linhaVenda['total'];
                    }
                }
                $totais = ['Total vendido: ' . money($totalVendido)];
                break;

            case 'compras':
                $where = ['c.data BETWEEN ? AND ?'];
                $params = [$inicio, $fim];
                if (in_array($status, ['pendente', 'recebida', 'cancelada'], true)) {
                    $where[] = 'c.status = ?';
                    $params[] = $status;
                }
                $linhas = Database::fetchAll(
                    'SELECT c.data, COALESCE(NULLIF(f.nome_fantasia, ""), f.razao_social, "Sem fornecedor") AS fornecedor,
                            c.status, c.total, COALESCE(i.itens, 0) AS itens
                       FROM compras c
                       LEFT JOIN fornecedores f ON f.id = c.fornecedor_id
                       LEFT JOIN (SELECT compra_id, COUNT(*) AS itens FROM itens_compra GROUP BY compra_id) i ON i.compra_id = c.id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY c.data DESC, c.id DESC',
                    $params
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Fornecedor', 'key' => 'fornecedor'],
                    ['label' => 'Itens', 'key' => 'itens'],
                    ['label' => 'Total', 'key' => 'total', 'tipo' => 'money'],
                    ['label' => 'Status', 'key' => 'status'],
                ];
                $totais = [
                    'Total comprado: ' . money(array_sum(array_column($linhas, 'total'))),
                    'Compras: ' . count($linhas),
                ];
                break;

            case 'agendamentos':
            default:
                $where = ['a.data BETWEEN ? AND ?'];
                $params = [$inicio, $fim];
                if ($profissionalId > 0) {
                    $where[] = 'a.profissional_id = ?';
                    $params[] = $profissionalId;
                }
                if (in_array($status, ['pendente', 'confirmado', 'concluido', 'cancelado', 'faltou'], true)) {
                    $where[] = 'a.status = ?';
                    $params[] = $status;
                }
                $linhas = Database::fetchAll(
                    'SELECT a.data, a.hora_inicio, a.codigo, c.nome AS cliente, p.nome AS profesional,
                            s.nome AS servico, a.valor, a.status
                       FROM agendamentos a
                       INNER JOIN clientes c ON c.id = a.cliente_id
                       INNER JOIN profissionais p ON p.id = a.profissional_id
                       INNER JOIN servicos s ON s.id = a.servico_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY a.data DESC, a.hora_inicio',
                    $params
                );
                $colunas = [
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Hora', 'key' => 'hora'],
                    ['label' => 'Codigo', 'key' => 'codigo'],
                    ['label' => 'Cliente', 'key' => 'cliente'],
                    ['label' => 'Profissional', 'key' => 'profissional'],
                    ['label' => 'Servico', 'key' => 'servico'],
                    ['label' => 'Valor', 'key' => 'valor', 'tipo' => 'money'],
                    ['label' => 'Status', 'key' => 'status'],
                ];
                $totais = ['Valor total: ' . money(array_sum(array_column($linhas, 'valor')))];
                break;

            case 'resumo':
                $where = ['DATE(a.data) BETWEEN ? AND ?'];
                $params = [$inicio, $fim];

                $agendamentos = Database::fetchAll(
                    'SELECT a.id, a.data, a.codigo, a.status, c.nome AS cliente, p.nome AS profesional,
                            s.nome AS servico, a.valor
                       FROM agendamentos a
                       INNER JOIN clientes c ON c.id = a.cliente_id
                       INNER JOIN profissionais p ON p.id = a.profissional_id
                       INNER JOIN servicos s ON s.id = a.servico_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY a.data DESC'
                );

                $atendimentos = Database::fetchAll(
                    'SELECT at.id, DATE(at.data) AS data, c.nome AS cliente, p.nome AS profesional,
                            COALESCE(s.nome, "-") AS servico, at.valor_servicos, at.desconto, at.total
                       FROM atendimentos at
                       INNER JOIN clientes c ON c.id = at.cliente_id
                       INNER JOIN profissionais p ON p.id = at.profissional_id
                       LEFT JOIN agendamentos a ON a.id = at.agendamento_id
                       LEFT JOIN servicos s ON s.id = a.servico_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY at.data DESC'
                );

                $comissoes = Database::fetchAll(
                    'SELECT c.data, p.nome AS profissional, c.tipo, c.base_valor, c.percentual, c.valor, c.status
                       FROM comissoes c
                       INNER JOIN profissionais p ON p.id = c.profissional_id
                      WHERE ' . implode(' AND ', $where) . '
                      ORDER BY c.data DESC'
                );

                $despesas = Database::fetchAll(
                    'SELECT data, descricao, categoria, forma_pagamento, valor FROM despesas
                       WHERE data BETWEEN ? AND ? ORDER BY data DESC',
                    [$inicio, $fim]
                );

                $faturamento = Database::fetchAll(
                    'SELECT DATE(data) AS data, COUNT(*) AS lancamentos, COALESCE(SUM(valor),0) AS total
                       FROM pagamentos
                      WHERE DATE(data) BETWEEN ? AND ? GROUP BY DATE(data) ORDER BY data DESC',
                    [$inicio, $fim]
                );

                $colunas = [
                    ['label' => 'Item', 'key' => 'nome', 'tipo' => 'text'],
                    ['label' => 'Tipo', 'key' => 'tipo', 'tipo' => 'text'],
                    ['label' => 'Data', 'key' => 'data', 'tipo' => 'date'],
                    ['label' => 'Valor', 'key' => 'valor', 'tipo' => 'money'],
                ];

                $linhas = [];

                foreach ($agendamentos as $a) {
                    $linhas[] = ['nome' => 'Agendamento ' . $a['codigo'], 'tipo' => 'agendamento', 'data' => date_br($a['data']), 'valor' => (float) $a['valor']];
                }
                foreach ($atendimentos as $at) {
                    $linhas[] = ['nome' => 'Atendimento', 'tipo' => 'atendimento', 'data' => date_br($at['data']), 'valor' => (float) $at['total']];
                }
                foreach ($comissoes as $c) {
                    $linhas[] = ['nome' => 'Comissao ' . $c['profissional'], 'tipo' => 'comissao', 'data' => date_br($c['data']), 'valor' => (float) $c['valor']];
                }
                foreach ($despesas as $d) {
                    $linhas[] = ['nome' => 'Despesa ' . $d['descricao'], 'tipo' => 'despesa', 'data' => date_br($d['data']), 'valor' => (float) $d['valor']];
                }
                foreach ($faturamento as $f) {
                    $linhas[] = ['nome' => 'Faturamento ' . date_br($f['data']), 'tipo' => 'faturamento', 'data' => date_br($f['data']), 'valor' => (float) $f['total']];
                }

                $totais = [
                    'Faturamento total: ' . money(array_sum(array_column($linhas, 'valor'))),
                    'Despesas totais: ' . money(array_sum(array_column($linhas, 'valor'))),
                    'Lucro estimado: ' . money((float) (array_sum(array_column($linhas, 'valor')) / 2)),
                ];
                break;
        }

        foreach ($linhas as &$linha) {
            if (isset($linha['hora_inicio'])) {
                $linha['hora'] = hora_br((string) $linha['hora_inicio']);
            }
        }
        unset($linha);

        return [
            'titulo' => $this->tipos[$tipo] ?? 'Relatorio',
            'colunas' => $colunas,
            'linhas' => $linhas,
            'totais' => $totais,
            'tipo' => $tipo,
        ];
    }
}