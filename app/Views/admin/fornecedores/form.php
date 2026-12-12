<?php
$editando = $fornecedor !== null;
$action = $editando ? url('admin/fornecedores/' . $fornecedor['id']) : url('admin/fornecedores');
$val = function (string $chave, $padrao = null) use ($fornecedor) {
    $base = $fornecedor[$chave] ?? $padrao;
    if ($chave === 'ativo' && !old('ativo') && !$fornecedor) {
        $base = 1;
    }
    return old($chave, $base);
};
$ativoAtual = (string) $val('ativo', '1');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar fornecedor' : 'Novo fornecedor' ?></h1>
        <div class="page-sub">Dados de contato e endereco do fornecedor.</div>
    </div>
    <a href="<?= url('admin/fornecedores') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-building me-2"></i>Dados da empresa</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="razao_social">Razao social *</label>
                            <input type="text" class="form-control" id="razao_social" name="razao_social" value="<?= e($val('razao_social', '')) ?>" required maxlength="180">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="cnpj">CNPJ</label>
                            <input type="text" class="form-control" id="cnpj" name="cnpj" value="<?= e($val('cnpj', '')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="nome_fantasia">Nome fantasia</label>
                            <input type="text" class="form-control" id="nome_fantasia" name="nome_fantasia" value="<?= e($val('nome_fantasia', '')) ?>" maxlength="180">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="responsavel">Responsavel</label>
                            <input type="text" class="form-control" id="responsavel" name="responsavel" value="<?= e($val('responsavel', '')) ?>" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="telefone">Telefone</label>
                            <input type="text" class="form-control" id="telefone" name="telefone" value="<?= e($val('telefone', '')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="whatsapp">WhatsApp</label>
                            <input type="text" class="form-control" id="whatsapp" name="whatsapp" value="<?= e($val('whatsapp', '')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($val('email', '')) ?>" maxlength="150">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Endereco</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label" for="cep">CEP</label>
                            <input type="text" class="form-control" id="cep" name="cep" value="<?= e($val('cep', '')) ?>" maxlength="10">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="endereco">Endereco</label>
                            <input type="text" class="form-control" id="endereco" name="endereco" value="<?= e($val('endereco', '')) ?>" maxlength="180">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="numero">Numero</label>
                            <input type="text" class="form-control" id="numero" name="numero" value="<?= e($val('numero', '')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="bairro">Bairro</label>
                            <input type="text" class="form-control" id="bairro" name="bairro" value="<?= e($val('bairro', '')) ?>" maxlength="80">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="cidade">Cidade</label>
                            <input type="text" class="form-control" id="cidade" name="cidade" value="<?= e($val('cidade', '')) ?>" maxlength="80">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="estado">UF</label>
                            <input type="text" class="form-control" id="estado" name="estado" value="<?= e($val('estado', '')) ?>" maxlength="2" placeholder="SP">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header">Situacao e observacoes</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="ativo">Situacao</label>
                        <select class="form-select" id="ativo" name="ativo">
                            <option value="1" <?= $ativoAtual === '1' ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= $ativoAtual === '0' ? 'selected' : '' ?>>Inativo</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="observacoes">Observacoes</label>
                        <textarea class="form-control" id="observacoes" name="observacoes" rows="4"><?= e($val('observacoes', '')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar fornecedor' ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
