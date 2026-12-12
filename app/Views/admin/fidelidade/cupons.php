<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/fidelidade') ?>">Fidelidade</a> / Cupons</div>
        <h1>Cupons e promocoes</h1>
        <div class="page-sub"><?= count($cupons) ?> cupons cadastrados</div>
    </div>
    <a href="<?= url('admin/fidelidade') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Novo cupom</div>
            <div class="card-body">
                <?php if (can('fidelidade.gerenciar')): ?>
                    <form method="post" action="<?= url('admin/fidelidade/cupons') ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="codigo">Codigo *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="<?= e(old('codigo', '')) ?>" required maxlength="30" placeholder="Ex.: BEMVINDA10">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="tipo">Tipo</label>
                                <select class="form-select" id="tipo" name="tipo">
                                    <option value="percentual">Percentual (%)</option>
                                    <option value="fixo">Valor fixo (R$)</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="valor">Valor *</label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="valor" name="valor" value="<?= e(old('valor', '')) ?>" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label" for="validade">Validade</label>
                                <input type="date" class="form-control" id="validade" name="validade" value="<?= e(old('validade', '')) ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="uso_maximo">Uso maximo (0 = ilimitado)</label>
                                <input type="number" min="0" class="form-control" id="uso_maximo" name="uso_maximo" value="<?= e(old('uso_maximo', 0)) ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Cadastrar cupom</button>
                    </form>
                <?php else: ?>
                    <div class="text-muted-2">Voce nao tem permissao para criar cupons.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-soft">
            <div class="card-header">Cupons cadastrados</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle" data-table>
                        <thead>
                            <tr>
                                <th>Codigo</th>
                                <th>Tipo</th>
                                <th class="text-end">Valor</th>
                                <th>Validade</th>
                                <th class="text-center">Usos</th>
                                <th>Status</th>
                                <th class="text-end">Acoes</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cupons as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($c['codigo']) ?></td>
                                <td><?= $c['tipo'] === 'percentual' ? 'Percentual' : 'Fixo' ?></td>
                                <td class="text-end"><?= $c['tipo'] === 'percentual' ? number_br($c['valor'], 0) . '%' : money($c['valor']) ?></td>
                                <td><?= $c['validade'] ? date_br($c['validade']) : 'Sem validade' ?></td>
                                <td class="text-center"><?= (int) $c['usos'] ?><?= (int) $c['uso_maximo'] > 0 ? ' / ' . (int) $c['uso_maximo'] : '' ?></td>
                                <td><span class="badge <?= (int) $c['ativo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $c['ativo'] === 1 ? 'Ativo' : 'Inativo' ?></span></td>
                                <td class="text-end">
                                    <?php if (can('fidelidade.gerenciar')): ?>
                                        <form method="post" action="<?= url('admin/fidelidade/cupons/' . $c['id'] . '/alternar') ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-primary" title="Alternar status"><i class="bi bi-toggle2-on"></i></button>
                                        </form>
                                        <form method="post" action="<?= url('admin/fidelidade/cupons/' . $c['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir o cupom <?= e($c['codigo']) ?>?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$cupons): ?><div class="text-muted-2 py-3 text-center">Nenhum cupom cadastrado.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
