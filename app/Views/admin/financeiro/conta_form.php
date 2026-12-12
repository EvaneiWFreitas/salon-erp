<?php
$categorias = ['Aluguel', 'Produtos', 'Comissoes', 'Marketing', 'Utilidades', 'Impostos', 'Manutencao', 'Software', 'Outros'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/financeiro/pagar') ?>">Contas a pagar</a> / Nova</div>
        <h1>Nova conta a pagar</h1>
        <div class="page-sub">Cadastre um compromisso financeiro com vencimento.</div>
    </div>
    <a href="<?= url('admin/financeiro/pagar') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= url('admin/financeiro/pagar') ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft">
                <div class="card-header"><i class="bi bi-receipt me-2"></i>Dados da conta</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="descricao">Descricao *</label>
                            <input type="text" class="form-control" id="descricao" name="descricao" value="<?= e(old('descricao', '')) ?>" required maxlength="200" placeholder="Ex.: Aluguel do espaco - dezembro">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="fornecedor_id">Fornecedor</label>
                            <select class="form-select" id="fornecedor_id" name="fornecedor_id">
                                <option value="0">Sem fornecedor</option>
                                <?php foreach ($fornecedores as $fo): ?>
                                    <option value="<?= (int) $fo['id'] ?>" <?= (int) old('fornecedor_id', 0) === (int) $fo['id'] ? 'selected' : '' ?>><?= e($fo['nome_fantasia'] ?: $fo['razao_social']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="categoria">Categoria</label>
                            <input type="text" class="form-control" id="categoria" name="categoria" list="listaCategorias" value="<?= e(old('categoria', '')) ?>" maxlength="80">
                            <datalist id="listaCategorias">
                                <?php foreach ($categorias as $categoria): ?>
                                    <option value="<?= e($categoria) ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="valor">Valor (R$) *</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="valor" name="valor" value="<?= e(old('valor', '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="vencimento">Vencimento *</label>
                            <input type="date" class="form-control" id="vencimento" name="vencimento" value="<?= e(old('vencimento', date('Y-m-d'))) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observacoes">Observacoes</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?= e(old('observacoes', '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-soft">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Cadastrar conta</button>
                    <div class="form-text text-center mt-2">A conta entra como pendente na lista de contas a pagar.</div>
                </div>
            </div>
        </div>
    </div>
</form>
