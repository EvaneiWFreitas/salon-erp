<?php
$tipos = ['entrada' => ['Entrada', 'success'], 'saida' => ['Saida', 'danger'], 'ajuste' => ['Ajuste', 'warning'], 'consumo' => ['Consumo', 'info']];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/produtos') ?>">Produtos</a> / Movimentacoes</div>
        <h1><?= e($produto['nome']) ?></h1>
        <div class="page-sub">Saldo atual: <strong><?= (int) $produto['estoque'] ?></strong> unidades &middot; minimo <?= (int) $produto['estoque_minimo'] ?></div>
    </div>
    <a href="<?= url('admin/produtos') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-soft mb-3">
            <div class="card-header"><i class="bi bi-arrow-left-right me-2"></i>Nova movimentacao</div>
            <div class="card-body">
                <form method="post" action="<?= url('admin/produtos/' . $produto['id'] . '/movimentar') ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="tipo">Tipo *</label>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="entrada">Entrada</option>
                            <option value="saida">Saida</option>
                            <option value="ajuste">Ajuste (define saldo)</option>
                            <option value="consumo">Consumo interno</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="quantidade">Quantidade *</label>
                        <input type="number" class="form-control" id="quantidade" name="quantidade" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="custo_unitario">Custo unitario (R$)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="custo_unitario" name="custo_unitario" value="<?= e(number_format((float) $produto['custo'], 2, '.', '')) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="motivo">Motivo</label>
                        <input type="text" class="form-control" id="motivo" name="motivo" maxlength="180" placeholder="Ex.: Compra de reposicao">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Registrar</button>
                </form>
            </div>
        </div>
        <div class="card-soft">
            <div class="card-header">Resumo do produto</div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <dt class="col-5">Custo</dt><dd class="col-7"><?= money($produto['custo']) ?></dd>
                    <dt class="col-5">Preco</dt><dd class="col-7"><?= money($produto['preco']) ?></dd>
                    <dt class="col-5">Lote</dt><dd class="col-7"><?= e($produto['lote'] ?: '—') ?></dd>
                    <dt class="col-5">Validade</dt><dd class="col-7 mb-0"><?= $produto['validade'] ? date_br($produto['validade']) : '—' ?></dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-soft">
            <div class="card-header">Historico de movimentacoes</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle" data-table>
                        <thead><tr><th>Data</th><th>Tipo</th><th class="text-center">Qtd</th><th class="text-end">Custo un.</th><th>Motivo</th><th>Usuario</th></tr></thead>
                        <tbody>
                        <?php foreach ($movimentacoes as $m): ?>
                            <?php $info = $tipos[$m['tipo']] ?? ['Outro', 'secondary']; ?>
                            <tr>
                                <td><?= datetime_br($m['created_at']) ?></td>
                                <td><span class="badge bg-<?= e($info[1]) ?>"><?= e($info[0]) ?></span></td>
                                <td class="text-center"><?= (int) $m['quantidade'] ?></td>
                                <td class="text-end"><?= money($m['custo_unitario']) ?></td>
                                <td><?= e($m['motivo'] ?: '—') ?></td>
                                <td><?= e($m['usuario_nome'] ?: 'Sistema') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$movimentacoes): ?><div class="text-muted-2">Nenhuma movimentacao registrada.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
