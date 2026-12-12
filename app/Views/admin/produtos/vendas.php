<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1">Produtos / Vendas</div>
        <h1>Vendas de produtos</h1>
        <div class="page-sub"><?= count($vendas) ?> vendas &middot; total <?= money($total) ?></div>
    </div>
    <?php if (can('produtos.gerenciar')): ?>
        <a href="<?= url('admin/produtos/vendas/nova') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nova venda</a>
    <?php endif; ?>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/produtos/vendas') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Inicio</label>
            <input type="date" class="form-control" name="inicio" value="<?= e($inicio) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Fim</label>
            <input type="date" class="form-control" name="fim" value="<?= e($fim) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?= url('admin/produtos') ?>" class="btn btn-outline-primary"><i class="bi bi-box-seam me-1"></i> Gerenciar produtos</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Cliente</th>
                        <th>Profissional</th>
                        <th class="text-center">Itens</th>
                        <th class="text-end">Total</th>
                        <th>Pagamento</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($vendas as $v): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $v['id'] ?></td>
                        <td><?= datetime_br($v['data']) ?></td>
                        <td><?= e($v['cliente_nome'] ?: 'Consumidor final') ?></td>
                        <td><?= e($v['profissional_nome'] ?: '—') ?></td>
                        <td class="text-center"><?= (int) $v['total_itens'] ?></td>
                        <td class="text-end fw-semibold"><?= money($v['total']) ?></td>
                        <td>
                            <?php $statusBadge = ['paga' => ['bg-success', 'Paga'], 'pendente' => ['bg-warning text-dark', 'Pendente'], 'cancelada' => ['bg-secondary', 'Cancelada']][$v['status']] ?? ['bg-light text-dark', ucfirst((string) $v['status'])]; ?>
                            <span class="badge <?= $statusBadge[0] ?>"><?= $statusBadge[1] ?></span>
                            <span class="text-muted-2" style="font-size:.75rem"><?= e($v['forma_pagamento'] ?: '') ?></span>
                            <?php if (!empty($v['cupom_codigo'])): ?>
                                <span class="badge badge-soft-success">Cupom <?= e($v['cupom_codigo']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= url('admin/produtos/vendas/' . $v['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Ver</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
