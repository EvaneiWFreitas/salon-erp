<?php
$s = $stats;
$statusMap = agendamento_status_map();
$statusLabels = [];
$statusValues = [];
$statusColors = ['#e8b04b', '#22c55e', '#7028d8', '#ef4444', '#94a3b8'];
foreach ($chart['statusMes'] as $item) {
    $statusLabels[] = $statusMap[$item['status']]['label'] ?? ucfirst($item['status']);
    $statusValues[] = (int) $item['total'];
}
$topServLabels = array_column($chart['topServicos'], 'nome');
$topServValues = array_map('intval', array_column($chart['topServicos'], 'total'));
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Visao geral</h1>
        <div class="page-sub">Acompanhe o desempenho do salao em tempo real.</div>
    </div>
    <div class="d-flex gap-2">
        <?php if (can('agendamentos.gerenciar')): ?>
            <a href="<?= url('admin/agendamentos/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo agendamento</a>
        <?php endif; ?>
        <?php if (can('relatorios.ver')): ?>
            <a href="<?= url('admin/relatorios') ?>" class="btn btn-outline-primary"><i class="bi bi-bar-chart me-1"></i> Relatorios</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-cash-coin"></i></div>
            <div><div class="stat-label">Faturamento do mes</div><div class="stat-value"><?= money($s['faturamento_mes']) ?></div><div class="stat-hint">Hoje: <?= money($s['faturamento_dia']) ?></div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-calendar-check"></i></div>
            <div><div class="stat-label">Agendamentos hoje</div><div class="stat-value"><?= (int) $s['agendamentos_hoje'] ?></div><div class="stat-hint"><?= (int) $s['confirmados'] ?> confirmados / <?= (int) $s['pendentes'] ?> pendentes</div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-gold-soft"><i class="bi bi-people"></i></div>
            <div><div class="stat-label">Clientes ativos</div><div class="stat-value"><?= (int) $s['clientes'] ?></div><div class="stat-hint">Ticket medio: <?= money($s['ticket_medio']) ?></div></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon bg-info-soft"><i class="bi bi-graph-up-arrow"></i></div>
            <div><div class="stat-label">Lucro estimado</div><div class="stat-value"><?= money($s['lucro_estimado']) ?></div><div class="stat-hint">Comissoes: <?= money($s['comissoes_mes']) ?></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl">
        <div class="summary-tile"><span class="lbl">A receber</span><span class="val text-success"><?= money($s['a_receber']) ?></span></div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="summary-tile"><span class="lbl">A pagar</span><span class="val text-danger"><?= money($s['a_pagar']) ?></span></div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="summary-tile"><span class="lbl">Despesas do mes</span><span class="val"><?= money($s['despesas_mes']) ?></span></div>
    </div>
    <div class="col-sm-6 col-xl">
        <div class="summary-tile"><span class="lbl">Estoque baixo</span><span class="val <?= (int) $s['estoque_baixo'] > 0 ? 'text-danger' : '' ?>"><?= (int) $s['estoque_baixo'] ?> itens</span></div>
    </div>
    <div class="col-sm-6 col-xl">
        <?php if (can('produtos.ver')): ?>
            <a href="<?= url('admin/compras?status=pendente') ?>" class="summary-tile summary-tile-link">
                <span class="lbl">Compras pendentes</span>
                <span class="val <?= (int) $s['compras_pendentes'] > 0 ? 'text-warning' : '' ?>"><?= (int) $s['compras_pendentes'] ?> &middot; <?= money($s['compras_pendentes_valor']) ?></span>
            </a>
        <?php else: ?>
            <div class="summary-tile"><span class="lbl">Compras pendentes</span><span class="val"><?= (int) $s['compras_pendentes'] ?> &middot; <?= money($s['compras_pendentes_valor']) ?></span></div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card-soft h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Faturamento dos ultimos 7 dias</span>
                <span class="badge badge-soft-primary"><?= money(array_sum($chart['valores7'])) ?></span>
            </div>
            <div class="card-body"><div class="chart-box"><canvas id="chartFaturamento7"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-soft h-100">
            <div class="card-header">Status dos agendamentos (mes)</div>
            <div class="card-body"><div class="chart-box"><canvas id="chartStatus"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card-soft h-100">
            <div class="card-header">Evolucao do faturamento (6 meses)</div>
            <div class="card-body"><div class="chart-box-sm"><canvas id="chartFaturamentoMes"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-soft h-100">
            <div class="card-header">Servicos mais procurados</div>
            <div class="card-body"><div class="chart-box-sm"><canvas id="chartTopServicos"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card-soft h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Proximos agendamentos</span>
                <a href="<?= url('admin/agendamentos') ?>" class="btn btn-sm btn-outline-primary">Ver agenda</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Cliente</th><th>Servico</th><th>Profissional</th><th>Data</th><th>Hora</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($proximos as $a): ?>
                        <tr>
                            <td><a href="<?= url('admin/agendamentos/' . $a['id']) ?>" class="fw-semibold text-decoration-none"><?= e($a['cliente_nome']) ?></a></td>
                            <td><?= e($a['servico_nome']) ?></td>
                            <td class="text-muted-2"><?= e($a['profissional_nome']) ?></td>
                            <td><?= date_br($a['data']) ?></td>
                            <td><?= hora_br($a['hora_inicio']) ?></td>
                            <td><?= status_badge($a['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$proximos): ?>
                        <tr><td colspan="6" class="text-center text-muted-2 py-4">Nenhum agendamento futuro.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card-soft mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Estoque baixo</span>
                <?php if (can('produtos.gerenciar')): ?><a href="<?= url('admin/produtos') ?>" class="btn btn-sm btn-outline-primary">Gerenciar</a><?php endif; ?>
            </div>
            <div class="card-body py-2">
                <?php foreach ($estoqueBaixo as $p): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div class="fw-semibold" style="font-size:.88rem"><?= e($p['nome']) ?></div>
                        <span class="badge badge-soft-danger"><?= (int) $p['estoque'] ?> em estoque</span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$estoqueBaixo): ?>
                    <div class="text-muted-2 py-3 text-center">Todos os produtos com estoque saudavel.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-soft">
            <div class="card-header">Aniversariantes do mes</div>
            <div class="card-body py-2">
                <?php foreach (array_slice($aniversariantes, 0, 6) as $c): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold" style="font-size:.88rem"><?= e($c['nome']) ?></div>
                            <div class="text-muted-2" style="font-size:.75rem"><?= date_br($c['data_nascimento']) ?></div>
                        </div>
                        <?php if (!empty($c['whatsapp'])): ?>
                            <a href="<?= e(whatsapp_link($c['whatsapp'], 'Feliz aniversario, ' . $c['nome'] . '! A equipe do ' . setting('salon_nome', 'salao') . ' deseja um dia especial.')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary btn-icon"><i class="bi bi-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$aniversariantes): ?>
                    <div class="text-muted-2 py-3 text-center">Nenhum aniversariante este mes.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#6f6a7a';

    const fmt = (v) => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 });

    new Chart(document.getElementById('chartFaturamento7'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chart['labels7'], JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{
                label: 'Faturamento',
                data: <?= json_encode($chart['valores7']) ?>,
                borderColor: '#7028d8',
                backgroundColor: 'rgba(112,40,216,0.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#7028d8',
                pointRadius: 4
            }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: (v) => 'R$ ' + v } } } }
    });

    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ data: <?= json_encode($statusValues) ?>, backgroundColor: <?= json_encode($statusColors) ?>, borderWidth: 0 }]
        },
        options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('chartFaturamentoMes'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($chart['labelsMes'], JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ label: 'Faturamento', data: <?= json_encode($chart['valoresMes']) ?>, backgroundColor: '#7028d8', borderRadius: 8, maxBarThickness: 42 }]
        },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: (v) => 'R$ ' + v } } } }
    });

    new Chart(document.getElementById('chartTopServicos'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($topServLabels, JSON_UNESCAPED_UNICODE) ?>,
            datasets: [{ label: 'Agendamentos', data: <?= json_encode($topServValues) ?>, backgroundColor: '#e8b04b', borderRadius: 8, maxBarThickness: 26 }]
        },
        options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
