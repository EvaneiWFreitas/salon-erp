<?php
$badges = [
    'pendente' => ['warning', 'Pendente'],
    'recebida' => ['success', 'Recebida'],
    'cancelada' => ['secondary', 'Cancelada'],
];
$badge = $badges[$compra['status']] ?? ['secondary', $compra['status']];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/compras') ?>">Compras</a> / #<?= (int) $compra['id'] ?></div>
        <h1>Compra #<?= (int) $compra['id'] ?> <span class="badge badge-soft-<?= e($badge[0]) ?> align-middle"><?= e($badge[1]) ?></span></h1>
        <div class="page-sub"><?= date_br($compra['data']) ?> &middot; <?= money($compra['total']) ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (can('produtos.gerenciar') && $compra['status'] === 'pendente'): ?>
            <form method="post" action="<?= url('admin/compras/' . $compra['id'] . '/receber') ?>" data-confirm="Confirmar o recebimento desta compra? O estoque sera atualizado.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Marcar como recebida</button>
            </form>
        <?php endif; ?>
        <?php if (can('produtos.gerenciar') && $compra['status'] !== 'cancelada'): ?>
            <form method="post" action="<?= url('admin/compras/' . $compra['id'] . '/cancelar') ?>" data-confirm="Cancelar esta compra?<?= $compra['status'] === 'recebida' ? ' O estoque sera estornado.' : '' ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i> Cancelar compra</button>
            </form>
        <?php endif; ?>
        <?php if (can('produtos.gerenciar') && $compra['status'] !== 'recebida'): ?>
            <form method="post" action="<?= url('admin/compras/' . $compra['id'] . '/excluir') ?>" data-confirm="Excluir definitivamente esta compra?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-trash me-1"></i> Excluir</button>
            </form>
        <?php endif; ?>
        <a href="<?= url('admin/compras') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-box-seam me-2"></i>Itens da compra</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th class="text-center">Qtd</th>
                                <th class="text-end">Custo un.</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($itens as $item): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($item['nome']) ?></div>
                                    <div class="text-muted-2" style="font-size:.76rem">
                                        <?= e($item['codigo_barras'] ?: 'Sem codigo') ?> &middot; estoque atual <?= (int) $item['estoque'] ?>
                                    </div>
                                </td>
                                <td class="text-center"><?= (int) $item['quantidade'] ?></td>
                                <td class="text-end"><?= money($item['custo_unitario']) ?></td>
                                <td class="text-end fw-semibold"><?= money($item['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end"><?= money($compra['total']) ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <?php if (!empty($compra['observacoes'])): ?>
            <div class="card-soft mt-3">
                <div class="card-header"><i class="bi bi-journal-text me-2"></i>Observacoes</div>
                <div class="card-body text-muted-2"><?= nl2br(e($compra['observacoes'])) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-truck me-2"></i>Fornecedor</div>
            <div class="card-body">
                <div class="fw-semibold"><?= e($compra['nome_fantasia'] ?: ($compra['razao_social'] ?: 'Sem fornecedor')) ?></div>
                <?php if (!empty($compra['razao_social']) && !empty($compra['nome_fantasia'])): ?>
                    <div class="text-muted-2" style="font-size:.82rem"><?= e($compra['razao_social']) ?></div>
                <?php endif; ?>
                <dl class="detail-list mt-3 mb-0">
                    <?php if (!empty($compra['fornecedor_telefone'])): ?>
                        <dt>Telefone</dt><dd><?= e($compra['fornecedor_telefone']) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($compra['fornecedor_email'])): ?>
                        <dt>E-mail</dt><dd><?= e($compra['fornecedor_email']) ?></dd>
                    <?php endif; ?>
                    <dt>Registrada por</dt><dd><?= e($compra['usuario_nome'] ?: '—') ?></dd>
                    <dt>Data</dt><dd><?= date_br($compra['data']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
