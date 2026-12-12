<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/produtos/vendas') ?>">Vendas</a> / #<?= (int) $venda['id'] ?></div>
        <h1>Venda #<?= (int) $venda['id'] ?></h1>
        <div class="page-sub"><?= datetime_br($venda['data']) ?> &middot; <?= e($venda['usuario_nome'] ?: 'Sistema') ?></div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary" data-print><i class="bi bi-printer me-1"></i> Imprimir</button>
        <a href="<?= url('admin/produtos/vendas') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-soft receipt">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="fw-bold" style="font-family:'Playfair Display',serif;font-size:1.3rem">Studio Bella</div>
                        <div class="text-muted-2" style="font-size:.85rem"><?= e(setting('endereco', 'Av. Paulista, 1000')) ?> · <?= e(setting('telefone', '(11) 3000-0000')) ?></div>
                    </div>
                    <div class="text-end text-muted-2" style="font-size:.85rem">
                        Venda #<?= (int) $venda['id'] ?><br><?= datetime_br($venda['data']) ?>
                    </div>
                </div>
                <hr>
                <div class="row g-2" style="font-size:.9rem">
                    <div class="col-6"><span class="text-muted-2">Cliente:</span> <?= e($venda['cliente_nome'] ?: 'Consumidor final') ?></div>
                    <div class="col-6"><span class="text-muted-2">Profissional:</span> <?= e($venda['profissional_nome'] ?: '—') ?></div>
                    <div class="col-6"><span class="text-muted-2">Pagamento:</span> <?= e($formas[$venda['forma_pagamento']] ?? ucfirst((string) $venda['forma_pagamento'])) ?></div>
                    <div class="col-6"><span class="text-muted-2">Situacao:</span> <?= ['paga' => 'Paga', 'pendente' => 'Pendente', 'cancelada' => 'Cancelada'][$venda['status']] ?? ucfirst((string) $venda['status']) ?></div>
                </div>
                <hr>
                <table class="table table-sm align-middle">
                    <thead><tr><th>Item</th><th class="text-center">Qtd</th><th class="text-end">Unit.</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($itens as $it): ?>
                        <tr>
                            <td><?= e($it['nome']) ?></td>
                            <td class="text-center"><?= (int) $it['quantidade'] ?></td>
                            <td class="text-end"><?= money($it['preco_unitario']) ?></td>
                            <td class="text-end"><?= money($it['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!empty($venda['observacoes'])): ?>
                    <div class="text-muted-2 mb-2" style="font-size:.85rem"><strong>Obs.:</strong> <?= nl2br(e($venda['observacoes'])) ?></div>
                <?php endif; ?>
                <div class="mt-2">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= money($venda['subtotal']) ?></span></div>
                    <div class="d-flex justify-content-between"><span>Desconto</span><span>- <?= money($venda['desconto']) ?></span></div>
                    <?php if (!empty($venda['cupom_codigo'])): ?>
                        <div class="d-flex justify-content-between"><span>Cupom</span><span class="badge badge-soft-success"><?= e($venda['cupom_codigo']) ?></span></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between fw-bold fs-5 border-top mt-2 pt-2"><span>Total</span><span><?= money($venda['total']) ?></span></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-soft">
            <div class="card-header">Acoes</div>
            <div class="card-body d-grid gap-2">
                <a href="<?= url('admin/produtos/vendas/nova') ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Nova venda</a>
                <?php if (!empty($venda['cliente_id'])): ?>
                    <a href="<?= url('admin/clientes/' . $venda['cliente_id']) ?>" class="btn btn-outline-primary"><i class="bi bi-person me-1"></i> Ver cliente</a>
                <?php endif; ?>
                <?php if ($venda['status'] === 'pendente'): ?>
                    <a href="<?= url('admin/financeiro/receber') ?>" class="btn btn-outline-primary"><i class="bi bi-cash-coin me-1"></i> Contas a receber</a>
                <?php endif; ?>
                <?php if ($venda['status'] !== 'cancelada' && can('produtos.gerenciar')): ?>
                    <form method="post" action="<?= url('admin/produtos/vendas/' . $venda['id'] . '/cancelar') ?>" data-confirm="Cancelar esta venda? O estoque sera estornado e os lancamentos financeiros removidos.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-octagon me-1"></i> Cancelar venda</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
