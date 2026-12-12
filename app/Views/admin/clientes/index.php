<?php
$f = $filtros ?? ['q' => '', 'ativo' => ''];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Clientes</h1>
        <div class="page-sub">Gerencie o cadastro, historico e fidelidade das clientes.</div>
    </div>
    <?php if (can('clientes.gerenciar')): ?>
        <a href="<?= url('admin/clientes/novo') ?>" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Novo cliente</a>
    <?php endif; ?>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/clientes') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label">Buscar</label>
            <input type="text" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Nome, CPF, telefone, e-mail ou codigo">
        </div>
        <div class="col-md-3">
            <label class="form-label">Situacao</label>
            <select class="form-select" name="ativo">
                <option value="">Todas</option>
                <option value="1" <?= $f['ativo'] === '1' ? 'selected' : '' ?>>Ativos</option>
                <option value="0" <?= $f['ativo'] === '0' ? 'selected' : '' ?>>Inativos</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i> Filtrar</button>
            <a href="<?= url('admin/clientes') ?>" class="btn btn-outline-primary">Limpar</a>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Contato</th>
                    <th>Ultima visita</th>
                    <th class="text-end">Total gasto</th>
                    <th class="text-center">Fidelidade</th>
                    <th>Situacao</th>
                    <th class="text-end">Acoes</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clientes as $c): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar-initials"><?= e(mb_strtoupper(mb_substr($c['nome'], 0, 1))) ?></span>
                            <div>
                                <a href="<?= url('admin/clientes/' . $c['id']) ?>" class="fw-semibold text-decoration-none d-block"><?= e($c['nome']) ?></a>
                                <span class="text-muted-2" style="font-size:.75rem"><?= e($c['codigo']) ?><?= !empty($c['vip']) ? ' <span class="badge badge-soft-warning">VIP</span>' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:.85rem"><?= e($c['whatsapp'] ?: $c['telefone'] ?: '—') ?></div>
                        <div class="text-muted-2" style="font-size:.75rem"><?= e($c['email'] ?: '') ?></div>
                    </td>
                    <td class="text-muted-2" style="font-size:.85rem"><?= $c['ultima_visita'] ? date_br($c['ultima_visita']) : '—' ?></td>
                    <td class="text-end fw-semibold"><?= money($c['total_gasto']) ?></td>
                    <td class="text-center"><span class="badge badge-soft-primary"><?= (int) $c['pontos_fidelidade'] ?> pts</span></td>
                    <td><?= (int) $c['ativo'] === 1 ? '<span class="badge badge-soft-success">Ativo</span>' : '<span class="badge badge-soft-secondary">Inativo</span>' ?></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="<?= url('admin/clientes/' . $c['id']) ?>" class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="tooltip" title="Ver ficha"><i class="bi bi-eye"></i></a>
                            <?php if (can('clientes.gerenciar')): ?>
                                <a href="<?= url('admin/clientes/' . $c['id'] . '/editar') ?>" class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="tooltip" title="Editar"><i class="bi bi-pencil"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$clientes): ?>
        <div class="empty-state"><i class="bi bi-people"></i>Nenhum cliente encontrado com os filtros atuais.</div>
    <?php endif; ?>
</div>
