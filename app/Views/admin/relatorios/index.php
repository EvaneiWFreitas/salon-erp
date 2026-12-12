<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Relatorios gerenciais</h1>
        <div class="page-sub">Gere relatorios por periodo e exporte em CSV ou PDF.</div>
    </div>
</div>

<div class="card-soft mb-3">
    <div class="card-body">
        <form method="get" action="<?= url('admin/relatorios/gerar') ?>">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Tipo de relatorio</label>
                    <select class="form-select" name="tipo">
                        <?php foreach ($tipos as $chave => $label): ?>
                            <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">De</label>
                    <input type="date" class="form-control" name="inicio" value="<?= date('Y-m-01') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">ate</label>
                    <input type="date" class="form-control" name="fim" value="<?= date('Y-m-t') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Profissional</label>
                    <select class="form-select" name="profissional_id">
                        <option value="0">Todos</option>
                        <?php foreach ($profissionais as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-play-fill me-1"></i> Gerar</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($tipos as $chave => $label): ?>
        <div class="col-md-6 col-xl-4">
            <a class="card-soft h-100 text-decoration-none text-reset" href="<?= url('admin/relatorios/gerar?tipo=' . urlencode($chave) . '&inicio=' . date('Y-m-01') . '&fim=' . date('Y-m-t')) ?>">
                <div class="card-body d-flex gap-3 align-items-center">
                    <div class="stat-icon bg-primary-soft"><i class="bi bi-file-earmark-bar-graph"></i></div>
                    <div>
                        <div class="fw-semibold"><?= e($label) ?></div>
                        <div class="text-muted-2" style="font-size:.8rem">Clique para gerar o relatorio</div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>
