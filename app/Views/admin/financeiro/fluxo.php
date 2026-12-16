<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Fluxo de caixa</h1>
        <div class="page-sub"><?= date_br($inicio) ?> a <?= date_br($fim) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/receber') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-down-circle me-1"></i> Receber</a>
        <a href="<?= url('admin/financeiro/despesas') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-up-circle me-1"></i> Despesas</a>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/financeiro/fluxo') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">De</label>
            <input type="date" class="form-control" name="inicio" value="<?= e($inicio) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">ate</label>
            <input type="date" class="form-control" name="fim" value="<?= e($fim) ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-arrow-down-circle"></i></div>
            <div>
                <div class="stat-value text-success"><?= money($totalEntradas) ?></div>
                <div class="stat-label">Entradas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-danger-soft"><i class="bi bi-arrow-up-circle"></i></div>
            <div>
                <div class="stat-value text-danger"><?= money($totalSaidas) ?></div>
                <div class="stat-label">Saidas</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="stat-value <?= $saldo < 0 ? 'text-danger' : '' ?>"><?= money($saldo) ?></div>
                <div class="stat-label">Saldo do periodo</div>
            </div>
        </div>
    </div>
</div>

<div class="card-soft">
    <div class="card-header"><i class="bi bi-list-ul me-2"></i>Movimentacoes</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Descricao</th>
                        <th>Origem / Categoria</th>
                        <th>Forma</th>
                        <th class="text-end">Valor</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($movimentos as $m): ?>
                    <?php $entrada = $m['fluxo_tipo'] === 'entrada'; ?>
                    <tr>
                        <td><?= $entrada ? datetime_br($m['data']) : date_br($m['data']) ?></td>
                        <td><span class="badge <?= $entrada ? 'bg-success' : 'bg-danger' ?>"><?= $entrada ? 'Entrada' : 'Saida' ?></span></td>
                        <td><?= e($m['descricao']) ?></td>
                        <td><?= e($entrada ? ($m['origem'] ?? '—') : ($m['categoria'] ?? '—')) ?></td>
                        <td><?= e($formas[$m['forma_pagamento'] ?? ''] ?? ucfirst((string) ($m['forma_pagamento'] ?? ''))) ?></td>
                        <td class="text-end fw-semibold <?= $entrada ? 'text-success' : 'text-danger' ?>">
                            <?= $entrada ? '+' : '-' ?> <?= money($m['valor']) ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($entrada): ?>
                                <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Visualizar"
                                        data-bs-toggle="modal" data-bs-target="#modalVerPagamento" data-pagamento-id="<?= (int) $m['id'] ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if (can('financeiro.gerenciar')): ?>
                                    <form method="post" action="<?= url('admin/financeiro/fluxo/pagamento/' . $m['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir este pagamento de <?= money($m['valor']) ?>? A conta ou venda vinculada voltara a ficar pendente.">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted-2">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$movimentos): ?><div class="text-muted-2 py-3 text-center">Nenhuma movimentacao no periodo.</div><?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalVerPagamento" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Pagamento <span id="verPagId"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="verPagErro"></div>
                <dl class="row detail-list mb-0">
                    <dt class="col-5">Data</dt><dd class="col-7" id="verPagData">—</dd>
                    <dt class="col-5">Valor</dt><dd class="col-7" id="verPagValor">—</dd>
                    <dt class="col-5">Forma</dt><dd class="col-7" id="verPagForma">—</dd>
                    <dt class="col-5">Descricao</dt><dd class="col-7" id="verPagDescricao">—</dd>
                    <dt class="col-5">Cliente</dt><dd class="col-7" id="verPagCliente">—</dd>
                    <dt class="col-5">Atendimento</dt><dd class="col-7" id="verPagAtendimento">—</dd>
                    <dt class="col-5">Conta a receber</dt><dd class="col-7" id="verPagConta">—</dd>
                    <dt class="col-5">Venda</dt><dd class="col-7" id="verPagVenda">—</dd>
                    <dt class="col-5">Usuario</dt><dd class="col-7" id="verPagUsuario">—</dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalVerPagamento');
    if (!modal) return;

    const base = <?= json_encode(url('admin/financeiro/fluxo/pagamento')) ?>;
    const setText = function (id, valor) {
        document.getElementById(id).textContent = valor;
    };

    modal.addEventListener('show.bs.modal', async function (event) {
        const id = event.relatedTarget.getAttribute('data-pagamento-id');
        setText('verPagId', '#' + id);
        document.getElementById('verPagErro').classList.add('d-none');

        const res = await Salon.request(base + '/' + id + '/detalhes');
        if (!res.ok || !res.data.ok) {
            const erro = document.getElementById('verPagErro');
            erro.textContent = (res.data && res.data.message) || 'Nao foi possivel carregar os detalhes.';
            erro.classList.remove('d-none');
            return;
        }

        const p = res.data.pagamento;
        setText('verPagData', p.data);
        setText('verPagValor', p.valor);
        setText('verPagForma', p.forma);
        setText('verPagDescricao', p.descricao);
        setText('verPagCliente', p.cliente);
        setText('verPagAtendimento', p.atendimento);
        setText('verPagConta', p.conta);
        setText('verPagVenda', p.venda);
        setText('verPagUsuario', p.usuario);
    });
});
</script>
