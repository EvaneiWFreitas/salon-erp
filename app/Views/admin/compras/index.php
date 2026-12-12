<?php
$f = $filtros;
$badges = [
    'pendente' => ['warning', 'Pendente'],
    'recebida' => ['success', 'Recebida'],
    'cancelada' => ['secondary', 'Cancelada'],
];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/produtos') ?>">Estoque</a> / Compras</div>
        <h1>Compras de fornecedores</h1>
        <div class="page-sub"><?= count($compras) ?> compras no periodo &middot; <?= money($resumo['total']) ?> &middot; <?= (int) $resumo['pendentes'] ?> pendente(s)</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/fornecedores') ?>" class="btn btn-outline-primary"><i class="bi bi-truck me-1"></i> Fornecedores</a>
        <?php if (can('produtos.gerenciar')): ?>
            <a href="<?= url('admin/compras/nova') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nova compra</a>
        <?php endif; ?>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/compras') ?>">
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
            <label class="form-label">Situacao</label>
            <select class="form-select" name="status">
                <option value="">Todas</option>
                <?php foreach ($badges as $chave => $info): ?>
                    <option value="<?= e($chave) ?>" <?= $f['status'] === $chave ? 'selected' : '' ?>><?= e($info[1]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Buscar</label>
            <input type="text" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Fornecedor / obs.">
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1">Filtrar</button>
            <a href="<?= url('admin/compras') ?>" class="btn btn-outline-primary"><i class="bi bi-x-lg"></i></a>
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
                        <th>Fornecedor</th>
                        <th class="text-center">Itens</th>
                        <th class="text-end">Total</th>
                        <th>Situacao</th>
                        <th>Responsavel</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($compras as $c): ?>
                    <?php $badge = $badges[$c['status']] ?? ['secondary', $c['status']]; ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $c['id'] ?></td>
                        <td><?= date_br($c['data']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($c['nome_fantasia'] ?: ($c['razao_social'] ?: 'Sem fornecedor')) ?></div>
                            <?php if (!empty($c['razao_social']) && !empty($c['nome_fantasia'])): ?>
                                <div class="text-muted-2" style="font-size:.76rem"><?= e($c['razao_social']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= (int) $c['total_itens'] ?></td>
                        <td class="text-end fw-semibold"><?= money($c['total']) ?></td>
                        <td><span class="badge badge-soft-<?= e($badge[0]) ?>"><?= e($badge[1]) ?></span></td>
                        <td><?= e($c['usuario_nome'] ?: '—') ?></td>
                        <td class="text-end">
                            <a href="<?= url('admin/compras/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Ver</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
