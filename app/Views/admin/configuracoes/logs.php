<?php
$f = $filtros;
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Logs do sistema</h1>
        <div class="page-sub">Auditoria das acoes realizadas pelos usuarios.</div>
    </div>
    <a href="<?= url('admin/configuracoes') ?>" class="btn btn-outline-primary"><i class="bi bi-gear me-1"></i> Configuracoes</a>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/configuracoes/logs') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Busca</label>
            <input type="text" class="form-control" name="q" value="<?= e($f['q']) ?>" placeholder="Acao ou detalhes">
        </div>
        <div class="col-md-2">
            <label class="form-label">Modulo</label>
            <select class="form-select" name="modulo">
                <option value="">Todos</option>
                <?php foreach ($modulos as $m): ?>
                    <option value="<?= e($m['modulo']) ?>" <?= $f['modulo'] === $m['modulo'] ? 'selected' : '' ?>><?= e($m['modulo']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">De</label>
            <input type="date" class="form-control" name="inicio" value="<?= e($f['inicio']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">ate</label>
            <input type="date" class="form-control" name="fim" value="<?= e($f['fim']) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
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
                        <th>Usuario</th>
                        <th>Acao</th>
                        <th>Modulo</th>
                        <th>Detalhes</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td><?= (int) $l['id'] ?></td>
                        <td class="text-nowrap"><?= datetime_br($l['created_at']) ?></td>
                        <td><?= e($l['usuario_nome'] ?: 'Sistema') ?></td>
                        <td><span class="badge badge-soft-primary"><?= e($l['acao']) ?></span></td>
                        <td><?= e($l['modulo']) ?></td>
                        <td class="text-muted-2" style="max-width:360px;font-size:.82rem"><?= e((string) $l['detalhes']) ?></td>
                        <td><?= e($l['ip'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$logs): ?><div class="text-muted-2 py-3 text-center">Nenhum log encontrado.</div><?php endif; ?>
    </div>
</div>
