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
        <h1>Contas a receber</h1>
        <div class="page-sub">Controle de recebimentos de atendimentos e vendas.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/fluxo') ?>" class="btn btn-outline-primary"><i class="bi bi-graph-up me-1"></i> Fluxo</a>
        <a href="<?= url('admin/financeiro/pagar') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-up-circle me-1"></i> Contas a pagar</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-value"><?= money($resumo['pendente'] ?? 0) ?></div>
                <div class="stat-label">Pendente</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="stat-value"><?= money($resumo['pago'] ?? 0) ?></div>
                <div class="stat-label">Recebido</div>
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

<form class="filters-bar" method="get" action="<?= url('admin/financeiro/receber') ?>">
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
                        <th>Cliente</th>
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
                        <td><?= e($conta['cliente_nome'] ?: 'Consumidor final') ?></td>
                        <td class="<?= $vencida ? 'text-danger fw-semibold' : '' ?>">
                            <?= date_br($conta['vencimento']) ?>
                            <?php if ($vencida): ?><span class="badge bg-danger ms-1">Vencida</span><?php endif; ?>
                        </td>
                        <td class="text-end fw-semibold"><?= money($conta['valor']) ?></td>
                        <td><span class="badge bg-<?= e($info[1]) ?>"><?= e($info[0]) ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Visualizar"
                                    data-bs-toggle="modal" data-bs-target="#modalVerReceber" data-conta-id="<?= (int) $conta['id'] ?>">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if ($conta['status'] === 'pendente' && can('financeiro.gerenciar')): ?>
                                <button type="button" class="btn btn-sm btn-success"
                                        data-bs-toggle="modal" data-bs-target="#modalReceber"
                                        data-conta-id="<?= (int) $conta['id'] ?>"
                                        data-conta-descricao="<?= e($conta['descricao']) ?>"
                                        data-conta-valor="<?= e(number_format((float) $conta['valor'], 2, '.', '')) ?>">
                                    <i class="bi bi-cash-coin me-1"></i> Receber
                                </button>
                            <?php endif; ?>
                            <?php if (can('financeiro.gerenciar') && $conta['status'] !== 'paga' && (int) ($conta['pagamentos_count'] ?? 0) === 0): ?>
                                <form method="post" action="<?= url('admin/financeiro/receber/' . $conta['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir a conta a receber #<?= (int) $conta['id'] ?> (<?= e($conta['descricao']) ?>)?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                            <?php if ($conta['status'] !== 'pendente'): ?>
                                <span class="text-muted-2 ms-1"><?= $conta['pago_em'] ? datetime_br($conta['pago_em']) : '—' ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalReceber" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="formReceber">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Registrar recebimento</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted-2 mb-3" id="receberDescricao"></p>
                <div class="mb-3">
                    <label class="form-label" for="receberValor">Valor recebido (R$) *</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="receberValor" name="valor" required>
                </div>
                <div>
                    <label class="form-label" for="receberForma">Forma de pagamento</label>
                    <select class="form-select" id="receberForma" name="forma_pagamento">
                        <option value="dinheiro">Dinheiro</option>
                        <option value="pix">PIX</option>
                        <option value="credito">Cartao de credito</option>
                        <option value="debito">Cartao de debito</option>
                        <option value="transferencia">Transferencia</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2 me-1"></i> Confirmar recebimento</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalReceber');
    if (!modal) return;
    const form = document.getElementById('formReceber');
    const base = <?= json_encode(url('admin/financeiro/receber')) ?>;
    modal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const id = btn.getAttribute('data-conta-id');
        form.action = base + '/' + id + '/pagar';
        document.getElementById('receberDescricao').textContent = btn.getAttribute('data-conta-descricao');
        document.getElementById('receberValor').value = btn.getAttribute('data-conta-valor');
    });
});
</script>

<div class="modal fade" id="modalVerReceber" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Conta a receber <span id="verReceberId"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="verReceberErro"></div>
                <dl class="row detail-list">
                    <dt class="col-sm-4">Descricao</dt><dd class="col-sm-8" id="verReceberDescricao">—</dd>
                    <dt class="col-sm-4">Cliente</dt><dd class="col-sm-8" id="verReceberCliente">—</dd>
                    <dt class="col-sm-4">Vencimento</dt><dd class="col-sm-8" id="verReceberVencimento">—</dd>
                    <dt class="col-sm-4">Valor</dt><dd class="col-sm-8" id="verReceberValor">—</dd>
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8" id="verReceberStatus">—</dd>
                    <dt class="col-sm-4">Pago em</dt><dd class="col-sm-8" id="verReceberPagoEm">—</dd>
                    <dt class="col-sm-4">Total recebido</dt><dd class="col-sm-8" id="verReceberTotalPago">—</dd>
                    <dt class="col-sm-4">Atendimento</dt><dd class="col-sm-8" id="verReceberAtendimento">—</dd>
                    <dt class="col-sm-4">Venda</dt><dd class="col-sm-8" id="verReceberVenda">—</dd>
                    <dt class="col-sm-4">Criada em</dt><dd class="col-sm-8 mb-0" id="verReceberCriadoEm">—</dd>
                </dl>
                <h6 class="mt-4 mb-2"><i class="bi bi-cash-coin me-1"></i>Recebimentos</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Data</th><th class="text-end">Valor</th><th>Forma</th><th>Usuario</th></tr></thead>
                        <tbody id="verReceberPagamentos"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalVer = document.getElementById('modalVerReceber');
    if (!modalVer) return;

    const base = <?= json_encode(url('admin/financeiro/receber')) ?>;
    const setText = function (id, valor) {
        document.getElementById(id).textContent = valor;
    };

    modalVer.addEventListener('show.bs.modal', async function (event) {
        const id = event.relatedTarget.getAttribute('data-conta-id');
        setText('verReceberId', '#' + id);
        document.getElementById('verReceberErro').classList.add('d-none');
        document.getElementById('verReceberPagamentos').innerHTML = '';

        const res = await Salon.request(base + '/' + id + '/detalhes');
        if (!res.ok || !res.data.ok) {
            const erro = document.getElementById('verReceberErro');
            erro.textContent = (res.data && res.data.message) || 'Nao foi possivel carregar os detalhes.';
            erro.classList.remove('d-none');
            return;
        }

        const c = res.data.conta;
        setText('verReceberDescricao', c.descricao);
        setText('verReceberCliente', c.cliente);
        setText('verReceberVencimento', c.vencimento + (c.vencida ? ' (Vencida)' : ''));
        setText('verReceberValor', c.valor);
        setText('verReceberStatus', c.status);
        setText('verReceberPagoEm', c.pago_em);
        setText('verReceberTotalPago', c.total_pago);
        setText('verReceberAtendimento', c.atendimento);
        setText('verReceberVenda', c.venda);
        setText('verReceberCriadoEm', c.criado_em);

        const tbody = document.getElementById('verReceberPagamentos');
        if (res.data.pagamentos.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 4;
            td.className = 'text-center text-muted-2 py-3';
            td.textContent = 'Nenhum recebimento registrado.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        res.data.pagamentos.forEach(function (p) {
            const tr = document.createElement('tr');
            [p.data, p.valor, p.forma, p.usuario].forEach(function (valor, index) {
                const td = document.createElement('td');
                td.textContent = valor;
                if (index === 1) {
                    td.className = 'text-end fw-semibold text-success';
                }
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
    });
});
</script>
