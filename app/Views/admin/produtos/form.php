<?php
$editando = $produto !== null;
$action = $editando ? url('admin/produtos/' . $produto['id']) : url('admin/produtos');
$val = function (string $chave, $padrao = null) use ($produto) {
    $base = $produto[$chave] ?? $padrao;
    if ($chave === 'ativo' && !old('ativo') && !$produto) {
        $base = 1;
    }
    return old($chave, $base);
};
$ativoAtual = (string) $val('ativo', '1');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar produto' : 'Novo produto' ?></h1>
        <div class="page-sub">Cadastro de produto e controle de estoque.</div>
    </div>
    <a href="<?= url('admin/produtos') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-box-seam me-2"></i>Dados do produto</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="nome">Nome *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= e($val('nome', '')) ?>" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="codigo_barras">Codigo de barras</label>
                            <input type="text" class="form-control" id="codigo_barras" name="codigo_barras" value="<?= e($val('codigo_barras', '')) ?>" maxlength="60">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="categoria_id">Categoria</label>
                            <select class="form-select" id="categoria_id" name="categoria_id">
                                <option value="0">Sem categoria</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) $val('categoria_id', 0) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="marca">Marca</label>
                            <input type="text" class="form-control" id="marca" name="marca" value="<?= e($val('marca', '')) ?>" maxlength="80">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="fornecedor_id">Fornecedor</label>
                            <select class="form-select" id="fornecedor_id" name="fornecedor_id">
                                <option value="0">Sem fornecedor</option>
                                <?php foreach ($fornecedores as $fo): ?>
                                    <option value="<?= (int) $fo['id'] ?>" <?= (int) $val('fornecedor_id', 0) === (int) $fo['id'] ? 'selected' : '' ?>><?= e($fo['nome_fantasia'] ?: $fo['razao_social']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="foto">Foto</label>
                            <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                            <?php if (!empty($produto['foto'])): ?>
                                <div class="form-text">Atual: <?= e($produto['foto']) ?> (envie outra para substituir)</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="descricao">Descricao</label>
                            <textarea class="form-control" id="descricao" name="descricao" rows="2"><?= e($val('descricao', '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-boxes me-2"></i>Estoque e validade</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="estoque">Estoque atual *</label>
                            <input type="number" class="form-control" id="estoque" name="estoque" value="<?= e($val('estoque', 0)) ?>" min="0" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="estoque_minimo">Estoque minimo</label>
                            <input type="number" class="form-control" id="estoque_minimo" name="estoque_minimo" value="<?= e($val('estoque_minimo', 0)) ?>" min="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="validade">Validade</label>
                            <input type="date" class="form-control" id="validade" name="validade" value="<?= e($val('validade', '')) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="lote">Lote</label>
                            <input type="text" class="form-control" id="lote" name="lote" value="<?= e($val('lote', '')) ?>" maxlength="60">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="localizacao">Localizacao</label>
                            <input type="text" class="form-control" id="localizacao" name="localizacao" value="<?= e($val('localizacao', '')) ?>" maxlength="80" placeholder="Ex.: Prateleira A2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="ativo">Situacao</label>
                            <select class="form-select" id="ativo" name="ativo">
                                <option value="1" <?= $ativoAtual === '1' ? 'selected' : '' ?>>Ativo</option>
                                <option value="0" <?= $ativoAtual === '0' ? 'selected' : '' ?>>Inativo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-currency-dollar me-2"></i>Precos</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="custo">Custo (R$)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="custo" name="custo" value="<?= e($val('custo', '0.00')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="preco">Preco de venda (R$) *</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="preco" name="preco" value="<?= e($val('preco', '0.00')) ?>" required>
                    </div>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar produto' ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
