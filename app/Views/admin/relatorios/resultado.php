<?php
$f = $filtros;
$formatar = function (array $coluna, $valor) {
    $tipo = $coluna['tipo'] ?? '';
    if ($tipo === 'money') {
        return money((float) $valor);
    }
    if ($tipo === 'date') {
        return $valor ? date_br((string) $valor) : '—';
    }
    if ($tipo === 'datetime') {
        return $valor ? datetime_br((string) $valor) : '—';
    }
    return e((string) $valor);
};
$query = http_build_query([
    'tipo' => $f['tipo'],
    'inicio' => $f['inicio'],
    'fim' => $f['fim'],
    'profissional_id' => $f['profissional_id'],
    'status' => $f['status'],
]);
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/relatorios') ?>">Relatorios</a> / <?= e($relatorio['titulo']) ?></div>
        <h1><?= e($relatorio['titulo']) ?></h1>
        <div class="page-sub"><?= date_br($f['inicio']) ?> a <?= date_br($f['fim']) ?> &middot; <?= count($relatorio['linhas']) ?> registros</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/relatorios/exportar?' . $query . '&formato=csv') ?>" class="btn btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i> CSV</a>
        <a href="<?= url('admin/relatorios/exportar?' . $query . '&formato=pdf') ?>" class="btn btn-outline-primary"><i class="bi bi-filetype-pdf me-1"></i> PDF</a>
        <button type="button" class="btn btn-outline-primary" data-print><i class="bi bi-printer me-1"></i> Imprimir</button>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/relatorios/gerar') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Tipo</label>
            <select class="form-select" name="tipo">
                <?php foreach ($tipos as $chave => $label): ?>
                    <option value="<?= e($chave) ?>" <?= $f['tipo'] === $chave ? 'selected' : '' ?>><?= e($label) ?></option>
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
        <div class="col-md-3">
            <label class="form-label">Profissional</label>
            <select class="form-select" name="profissional_id">
                <option value="0">Todos</option>
                <?php foreach ($profissionais as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (int) $f['profissional_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Atualizar</button>
        </div>
    </div>
</form>

<?php if ($relatorio['totais'] !== []): ?>
    <div class="row g-3 mb-3">
        <?php foreach ($relatorio['totais'] as $total): ?>
            <div class="col-md-4">
                <div class="card-soft"><div class="card-body fw-semibold text-primary"><?= e($total) ?></div></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <?php foreach ($relatorio['colunas'] as $coluna): ?>
                            <th class="<?= in_array($coluna['tipo'] ?? '', ['money', 'date', 'datetime'], true) ? 'text-end' : '' ?>"><?= e($coluna['label']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($relatorio['linhas'] as $linha): ?>
                    <tr>
                        <?php foreach ($relatorio['colunas'] as $coluna): ?>
                            <td class="<?= ($coluna['tipo'] ?? '') === 'money' ? 'text-end' : (($coluna['tipo'] ?? '') === 'date' ? 'text-nowrap' : '') ?>"><?= $formatar($coluna, $linha[$coluna['key']] ?? '') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($relatorio['linhas'] === []): ?>
            <div class="empty-state py-4"><i class="bi bi-inbox"></i><p class="mb-0">Nenhum registro encontrado no periodo.</p></div>
        <?php endif; ?>
    </div>
</div>
