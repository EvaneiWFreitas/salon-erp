<?php
$editando = $usuario !== null;
$action = $editando ? url('admin/usuarios/' . $usuario['id']) : url('admin/usuarios');
$val = function (string $chave, $padrao = null) use ($usuario) {
    $base = $usuario[$chave] ?? $padrao;
    if ($chave === 'ativo' && !old('ativo') && !$usuario) {
        $base = 1;
    }
    return old($chave, $base);
};
$ativoAtual = (string) $val('ativo', '1');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar usuario' : 'Novo usuario' ?></h1>
        <div class="page-sub">Dados de acesso, perfil de permissao e vinculo com profissional.</div>
    </div>
    <a href="<?= url('admin/usuarios') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-person-badge me-2"></i>Dados do usuario</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label class="form-label" for="nome">Nome *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= e($val('nome', '')) ?>" required maxlength="150">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="telefone">Telefone</label>
                            <input type="text" class="form-control" id="telefone" name="telefone" value="<?= e($val('telefone', '')) ?>" maxlength="20">
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="email">E-mail *</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= e($val('email', '')) ?>" required maxlength="150">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="senha">Senha <?= $editando ? '' : '*' ?></label>
                            <input type="password" class="form-control" id="senha" name="senha" <?= $editando ? '' : 'required' ?> minlength="6" autocomplete="new-password">
                            <div class="form-text"><?= $editando ? 'Deixe em branco para manter a senha atual.' : 'Minimo de 6 caracteres.' ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-shield-lock me-2"></i>Acesso e vinculo</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="perfil_id">Perfil de acesso *</label>
                            <select class="form-select" id="perfil_id" name="perfil_id" required>
                                <option value="">Selecione</option>
                                <?php foreach ($perfis as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" <?= (int) $val('perfil_id', 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profissional_id">Profissional vinculado</label>
                            <select class="form-select" id="profissional_id" name="profissional_id">
                                <option value="0">Nenhum</option>
                                <?php foreach ($profissionais as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" <?= (int) $val('profissional_id', 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Vincule para que o usuario receba comissoes como profissional.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft">
                <div class="card-header">Situacao</div>
                <div class="card-body">
                    <select class="form-select mb-3" id="ativo" name="ativo">
                        <option value="1" <?= $ativoAtual === '1' ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= $ativoAtual === '0' ? 'selected' : '' ?>>Inativo</option>
                    </select>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar usuario' ?></button>
                </div>
            </div>
        </div>
    </div>
</form>
