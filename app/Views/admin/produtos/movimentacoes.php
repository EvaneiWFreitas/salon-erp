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
                        <thead><tr><th>Data</th><th>Tipo</th><th class="text-center">Qtd</th><th class="text-end">Custo un.</th><th>Motivo</th><th>Usuario</th><th class="text-end">Acoes</th></tr></thead>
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
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Visualizar"
                                            data-bs-toggle="modal" data-bs-target="#modalVerMov"
                                            data-data="<?= e(datetime_br($m['created_at'])) ?>"
                                            data-tipo="<?= e($info[0]) ?>"
                                            data-quantidade="<?= (int) $m['quantidade'] ?>"
                                            data-custo="<?= e(money($m['custo_unitario'])) ?>"
                                            data-motivo="<?= e($m['motivo'] ?: '—') ?>"
                                            data-referencia="<?= e($m['referencia_tipo'] ? $m['referencia_tipo'] . ($m['referencia_id'] ? ' #' . $m['referencia_id'] : '') : 'Manual') ?>"
                                            data-usuario="<?= e($m['usuario_nome'] ?: 'Sistema') ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <?php if (can('produtos.gerenciar')): ?>
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Editar"
                                                data-bs-toggle="modal" data-bs-target="#modalEditarMov"
                                                data-action="<?= url('admin/produtos/' . $produto['id'] . '/movimentacoes/' . $m['id'] . '/editar') ?>"
                                                data-tipo="<?= e($m['tipo']) ?>"
                                                data-quantidade="<?= (int) $m['quantidade'] ?>"
                                                data-custo="<?= e(number_format((float) $m['custo_unitario'], 2, '.', '')) ?>"
                                                data-motivo="<?= e($m['motivo'] ?: '') ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="post" action="<?= url('admin/produtos/' . $produto['id'] . '/movimentacoes/' . $m['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir esta movimentacao? O estoque do produto sera recalculado.">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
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

<div class="modal fade" id="modalVerMov" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalhes da movimentacao</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <dl class="row detail-list mb-0">
                    <dt class="col-5">Data</dt><dd class="col-7" id="verData"></dd>
                    <dt class="col-5">Tipo</dt><dd class="col-7" id="verTipo"></dd>
                    <dt class="col-5">Quantidade</dt><dd class="col-7" id="verQuantidade"></dd>
                    <dt class="col-5">Custo unitario</dt><dd class="col-7" id="verCusto"></dd>
                    <dt class="col-5">Motivo</dt><dd class="col-7" id="verMotivo"></dd>
                    <dt class="col-5">Referencia</dt><dd class="col-7" id="verReferencia"></dd>
                    <dt class="col-5">Usuario</dt><dd class="col-7" id="verUsuario"></dd>
                </dl>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditarMov" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" class="modal-content" id="formEditarMov">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Editar movimentacao</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="editTipo">Tipo *</label>
                    <select class="form-select" id="editTipo" name="tipo" required>
                        <option value="entrada">Entrada</option>
                        <option value="saida">Saida</option>
                        <option value="ajuste">Ajuste (define saldo)</option>
                        <option value="consumo">Consumo interno</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="editQuantidade">Quantidade *</label>
                    <input type="number" class="form-control" id="editQuantidade" name="quantidade" min="1" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="editCusto">Custo unitario (R$)</label>
                    <input type="number" step="0.01" min="0" class="form-control" id="editCusto" name="custo_unitario">
                </div>
                <div class="mb-0">
                    <label class="form-label" for="editMotivo">Motivo</label>
                    <input type="text" class="form-control" id="editMotivo" name="motivo" maxlength="180">
                </div>
                <div class="form-text mt-2"><i class="bi bi-info-circle me-1"></i>O estoque do produto sera recalculado automaticamente.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalVer = document.getElementById('modalVerMov');
    if (modalVer) {
        modalVer.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            document.getElementById('verData').textContent = btn.getAttribute('data-data');
            document.getElementById('verTipo').textContent = btn.getAttribute('data-tipo');
            document.getElementById('verQuantidade').textContent = btn.getAttribute('data-quantidade');
            document.getElementById('verCusto').textContent = btn.getAttribute('data-custo');
            document.getElementById('verMotivo').textContent = btn.getAttribute('data-motivo');
            document.getElementById('verReferencia').textContent = btn.getAttribute('data-referencia');
            document.getElementById('verUsuario').textContent = btn.getAttribute('data-usuario');
        });
    }

    const modalEditar = document.getElementById('modalEditarMov');
    if (modalEditar) {
        modalEditar.addEventListener('show.bs.modal', function (event) {
            const btn = event.relatedTarget;
            const form = document.getElementById('formEditarMov');
            form.action = btn.getAttribute('data-action');
            document.getElementById('editTipo').value = btn.getAttribute('data-tipo');
            document.getElementById('editQuantidade').value = btn.getAttribute('data-quantidade');
            document.getElementById('editCusto').value = btn.getAttribute('data-custo');
            document.getElementById('editMotivo').value = btn.getAttribute('data-motivo');
        });
    }
});
</script>
