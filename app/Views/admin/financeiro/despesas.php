<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
$categorias = ['Aluguel', 'Produtos', 'Comissoes', 'Marketing', 'Utilidades', 'Impostos', 'Manutencao', 'Software', 'Outros'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Despesas</h1>
        <div class="page-sub"><?= count($despesas) ?> lancamentos &middot; total <?= money($total) ?></div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/pagar') ?>" class="btn btn-outline-primary"><i class="bi bi-receipt me-1"></i> Contas a pagar</a>
        <?php if (can('financeiro.gerenciar')): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalDespesa"><i class="bi bi-plus-lg me-1"></i> Nova despesa</button>
        <?php endif; ?>
    </div>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/financeiro/despesas') ?>">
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

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Descricao</th>
                        <th>Categoria</th>
                        <th>Forma</th>
                        <th>Usuario</th>
                        <th class="text-end">Valor</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($despesas as $d): ?>
                    <tr>
                        <td><?= date_br($d['data']) ?></td>
                        <td><?= e($d['descricao']) ?></td>
                        <td><?= e($d['categoria'] ?: '—') ?></td>
                        <td><?= e($formas[$d['forma_pagamento']] ?? ucfirst((string) $d['forma_pagamento'])) ?></td>
                        <td><?= e($d['usuario_nome'] ?: 'Sistema') ?></td>
                        <td class="text-end fw-semibold text-danger">- <?= money($d['valor']) ?></td>
                        <td class="text-end">
                            <?php if (can('financeiro.gerenciar')): ?>
                                <form method="post" action="<?= url('admin/financeiro/despesas/' . $d['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir esta despesa?">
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
        <?php if (!$despesas): ?><div class="text-muted-2 py-3 text-center">Nenhuma despesa no periodo.</div><?php endif; ?>
    </div>
</div>

<div class="modal fade" id="modalDespesa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= url('admin/financeiro/despesas') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Nova despesa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="descricao">Descricao *</label>
                        <input type="text" class="form-control" id="descricao" name="descricao" required maxlength="200">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="data">Data *</label>
                        <input type="date" class="form-control" id="data" name="data" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="categoria">Categoria</label>
                        <input type="text" class="form-control" id="categoria" name="categoria" list="listaCatDespesa" maxlength="80">
                        <datalist id="listaCatDespesa">
                            <?php foreach ($categorias as $categoria): ?><option value="<?= e($categoria) ?>"><?php endforeach; ?>
                        </datalist>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="valor">Valor (R$) *</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="valor" name="valor" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="forma_pagamento">Forma</label>
                        <select class="form-select" id="forma_pagamento" name="forma_pagamento">
                            <?php foreach ($formas as $chave => $label): ?>
                                <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="observacoes">Observacoes</label>
                        <textarea class="form-control" id="observacoes" name="observacoes" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Registrar despesa</button>
            </div>
        </form>
    </div>
</div>
