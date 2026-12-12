<?php
$f = $filtros;
$statusInfo = [
    'pendente' => ['Pendente', 'warning text-dark'],
    'paga' => ['Paga', 'success'],
    'cancelado' => ['Cancelada', 'secondary'],
];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Contas a pagar</h1>
        <div class="page-sub">Compromissos financeiros com fornecedores e despesas fixas.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/despesas') ?>" class="btn btn-outline-primary"><i class="bi bi-cart-dash me-1"></i> Despesas</a>
        <?php if (can('financeiro.gerenciar')): ?>
            <a href="<?= url('admin/financeiro/pagar/nova') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Nova conta</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-value"><?= money($resumo['pendente'] ?? 0) ?></div>
                <div class="stat-label">A pagar no periodo</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="stat-value"><?= money($resumo['pago'] ?? 0) ?></div>
                <div class="stat-label">Pago no periodo</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-list-check"></i></div>
            <div>
                <div class="stat-value"><?= count($contas) ?></div>
                <div class="stat-label">Contas listadas</div>
            </div>
        </div>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/financeiro/pagar') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="pendente" <?= $f['status'] === 'pendente' ? 'selected' : '' ?>>Pendentes</option>
                <option value="paga" <?= $f['status'] === 'paga' ? 'selected' : '' ?>>Pagas</option>
                <option value="cancelado" <?= $f['status'] === 'cancelado' ? 'selected' : '' ?>>Canceladas</option>
                <option value="todos" <?= $f['status'] === 'todos' ? 'selected' : '' ?>>Todas</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Vencimento de</label>
            <input type="date" class="form-control" name="inicio" value="<?= e($f['inicio']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">ate</label>
            <input type="date" class="form-control" name="fim" value="<?= e($f['fim']) ?>">
        </div>
        <div class="col-md-3">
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
                        <th>Descricao</th>
                        <th>Fornecedor</th>
                        <th>Categoria</th>
                        <th>Vencimento</th>
                        <th class="text-end">Valor</th>
                        <th>Status</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($contas as $conta): ?>
                    <?php
                    $info = $statusInfo[$conta['status']] ?? [ucfirst($conta['status']), 'secondary'];
                    $vencida = $conta['status'] === 'pendente' && $conta['vencimento'] < date('Y-m-d');
                    ?>
                    <tr>
                        <td><?= (int) $conta['id'] ?></td>
                        <td><?= e($conta['descricao']) ?></td>
                        <td><?= e($conta['fornecedor_nome'] ?: '—') ?></td>
                        <td><?= e($conta['categoria'] ?: '—') ?></td>
                        <td class="<?= $vencida ? 'text-danger fw-semibold' : '' ?>">
                            <?= date_br($conta['vencimento']) ?>
                            <?php if ($vencida): ?><span class="badge bg-danger ms-1">Vencida</span><?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= money($conta['valor']) ?></td>
                        <td><span class="badge bg-<?= e($info[1]) ?>"><?= e($info[0]) ?></span></td>
                        <td class="text-end">
                            <?php if (can('financeiro.gerenciar')): ?>
                                <?php if ($conta['status'] === 'pendente'): ?>
                                    <button type="button" class="btn btn-sm btn-success"
                                            data-bs-toggle="modal" data-bs-target="#modalQuitar"
                                            data-conta-id="<?= (int) $conta['id'] ?>"
                                            data-conta-descricao="<?= e($conta['descricao']) ?>"
                                            data-conta-valor="<?= money($conta['valor']) ?>">
                                        <i class="bi bi-check2 me-1"></i> Pagar
                                    </button>
                                    <form method="post" action="<?= url('admin/financeiro/pagar/' . $conta['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir esta conta?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted-2"><?= $conta['pago_em'] ? datetime_br($conta['pago_em']) : '—' ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalQuitar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="formQuitar">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Pagar conta</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted-2 mb-1" id="quitarDescricao"></p>
                <p class="fs-4 fw-bold text-primary mb-3" id="quitarValor"></p>
                <label class="form-label" for="quitarForma">Forma de pagamento</label>
                <select class="form-select" id="quitarForma" name="forma_pagamento">
                    <option value="dinheiro">Dinheiro</option>
                    <option value="pix">PIX</option>
                    <option value="credito">Cartao de credito</option>
                    <option value="debito">Cartao de debito</option>
                    <option value="transferencia">Transferencia</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i> Confirmar pagamento</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalQuitar');
    if (!modal) return;
    const form = document.getElementById('formQuitar');
    const base = <?= json_encode(url('admin/financeiro/pagar')) ?>;
    modal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        form.action = base + '/' + btn.getAttribute('data-conta-id') + '/quitar';
        document.getElementById('quitarDescricao').textContent = btn.getAttribute('data-conta-descricao');
        document.getElementById('quitarValor').textContent = btn.getAttribute('data-conta-valor');
    });
});
</script>
