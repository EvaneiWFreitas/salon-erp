<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Fluxo de caixa</h1>
        <div class="page-sub"><?= date_br($inicio) ?> a <?= date_br($fim) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/receber') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-down-circle me-1"></i> Receber</a>
        <a href="<?= url('admin/financeiro/despesas') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-up-circle me-1"></i> Despesas</a>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/financeiro/fluxo') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">De</label>
            <input type="date" class="form-control" name="inicio" value="<?= e($inicio) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">ate</label>
            <input type="date" class="form-control" name="fim" value="<?= e($fim) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-arrow-down-circle"></i></div>
            <div>
                <div class="stat-value text-success"><?= money($totalEntradas) ?></div>
                <div class="stat-label">Entradas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-arrow-up-circle"></i></div>
            <div>
                <div class="stat-value text-danger"><?= money($totalSaidas) ?></div>
                <div class="stat-label">Saidas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="stat-value <?= $saldo < 0 ? 'text-danger' : '' ?>"><?= money($saldo) ?></div>
                <div class="stat-label">Saldo do periodo</div>
            </div>
        </div>
    </div>
</div>

<div class="card-soft">
    <div class="card-header"><i class="bi bi-list-ul me-2"></i>Movimentacoes</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Descricao</th>
                        <th>Origem / Categoria</th>
                        <th>Forma</th>
                        <th class="text-end">Valor</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($movimentos as $m): ?>
                    <?php $entrada = $m['fluxo_tipo'] === 'entrada'; ?>
                    <tr>
                        <td><?= $entrada ? datetime_br($m['data']) : date_br($m['data']) ?></td>
                        <td><span class="badge <?= $entrada ? 'bg-success' : 'bg-danger' ?>"><?= $entrada ? 'Entrada' : 'Saida' ?></span></td>
                        <td><?= e($m['descricao']) ?></td>
                        <td><?= e($entrada ? ($m['origem'] ?? '—') : ($m['categoria'] ?? '—')) ?></td>
                        <td><?= e($formas[$m['forma_pagamento'] ?? ''] ?? ucfirst((string) ($m['forma_pagamento'] ?? ''))) ?></td>
                        <td class="text-end fw-semibold <?= $entrada ? 'text-success' : 'text-danger' ?>">
                            <?= $entrada ? '+' : '-' ?> <?= money($m['valor']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$movimentos): ?><div class="text-muted-2 py-3 text-center">Nenhuma movimentacao no periodo.</div><?php endif; ?>
    </div>
</div>
