<?php
$f = $filtros;
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Comissoes</h1>
        <div class="page-sub"><?= date_br($f['inicio']) ?> a <?= date_br($f['fim']) ?> &middot; <?= count($comissoes) ?> lancamentos</div>
    </div>
    <?php if (can('comissoes.gerenciar')): ?>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPeriodo"><i class="bi bi-cash-stack me-1"></i> Pagar por periodo</button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-value"><?= money($totais['pendente']) ?></div>
                <div class="stat-label">Pendente</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="stat-value"><?= money($totais['paga']) ?></div>
                <div class="stat-label">Paga</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-percent"></i></div>
            <div>
                <div class="stat-value"><?= money($totais['geral']) ?></div>
                <div class="stat-label">Total no periodo</div>
            </div>
        </div>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/comissoes') ?>">
    <div class="row g-2 align-items-end">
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
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">Todos</option>
                <option value="pendente" <?= $f['status'] === 'pendente' ? 'selected' : '' ?>>Pendentes</option>
                <option value="paga" <?= $f['status'] === 'paga' ? 'selected' : '' ?>>Pagas</option>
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
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card-soft">
            <div class="card-header">Lancamentos de comissao</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle" data-table>
                        <thead>
                            <tr>
                                <th>Profissional</th>
                                <th>Data</th>
                                <th>Servico / Cliente</th>
                                <th class="text-end">Valor</th>
                                <th>Status</th>
                                <th class="text-end">Acoes</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($comissoes as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($c['profissional_nome']) ?></td>
                                <td><?= date_br($c['data']) ?></td>
                                <td>
                                    <div><?= e($c['servico_nome'] ?: '—') ?></div>
                                    <div class="text-muted-2" style="font-size:.76rem">
                                        <?= e($c['cliente_nome'] ?: '') ?><?php if (!empty($c['agendamento_codigo'])): ?> &middot; <?= e($c['agendamento_codigo']) ?><?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end fw-semibold"><?= money($c['valor']) ?></td>
                                <td>
                                    <?php if ($c['status'] === 'paga'): ?>
                                        <span class="badge bg-success">Paga</span>
                                        <?php if (!empty($c['pago_em'])): ?><div class="text-muted-2" style="font-size:.7rem"><?= date_br($c['pago_em']) ?></div><?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pendente</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($c['status'] === 'pendente' && can('comissoes.gerenciar')): ?>
                                        <button type="button" class="btn btn-sm btn-success"
                                                data-bs-toggle="modal" data-bs-target="#modalPagar"
                                                data-comissao-id="<?= (int) $c['id'] ?>"
                                                data-comissao-descricao="<?= e($c['profissional_nome'] . ' - ' . money($c['valor'])) ?>">
                                            <i class="bi bi-cash me-1"></i> Pagar
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted-2">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$comissoes): ?><div class="text-muted-2 py-3 text-center">Nenhuma comissao no periodo.</div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card-soft">
            <div class="card-header">Resumo por profissional</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Profissional</th><th class="text-end">Pendente</th><th class="text-end">Pago</th></tr></thead>
                        <tbody>
                        <?php foreach ($porProfissional as $pp): ?>
                            <tr>
                                <td><?= e($pp['nome']) ?></td>
                                <td class="text-end <?= (float) $pp['pendente'] > 0 ? 'fw-semibold text-warning' : 'text-muted-2' ?>"><?= money($pp['pendente']) ?></td>
                                <td class="text-end text-muted-2"><?= money($pp['pago']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPagar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <form method="post" class="modal-content" id="formPagarComissao">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Pagar comissao</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted-2 mb-3" id="pagarComissaoDescricao"></p>
                <label class="form-label" for="formaComissao">Forma de pagamento</label>
                <select class="form-select" id="formaComissao" name="forma_pagamento">
                    <?php foreach ($formas as $chave => $label): ?>
                        <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success">Confirmar</button>
            </div>
        </form>
    </div>
</div>

<?php if (can('comissoes.gerenciar')): ?>
<div class="modal fade" id="modalPeriodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= url('admin/comissoes/pagar-periodo') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Pagar comissoes por periodo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="periodoProfissional">Profissional *</label>
                    <select class="form-select" id="periodoProfissional" name="profissional_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($profissionais as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="periodoInicio">De</label>
                        <input type="date" class="form-control" id="periodoInicio" name="inicio" value="<?= e($f['inicio']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="periodoFim">ate</label>
                        <input type="date" class="form-control" id="periodoFim" name="fim" value="<?= e($f['fim']) ?>" required>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="periodoForma">Forma de pagamento</label>
                    <select class="form-select" id="periodoForma" name="forma_pagamento">
                        <?php foreach ($formas as $chave => $label): ?>
                            <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-text mt-2">Serao pagas todas as comissoes pendentes do profissional no periodo informado.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i> Pagar periodo</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalPagar');
    if (!modal) return;
    const form = document.getElementById('formPagarComissao');
    const base = <?= json_encode(url('admin/comissoes')) ?>;
    modal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        form.action = base + '/' + btn.getAttribute('data-comissao-id') + '/pagar';
        document.getElementById('pagarComissaoDescricao').textContent = btn.getAttribute('data-comissao-descricao');
    });
});
</script>
