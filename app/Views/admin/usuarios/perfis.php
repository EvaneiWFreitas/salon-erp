<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Perfis e permissoes</h1>
        <div class="page-sub">Defina quais modulos cada perfil pode acessar.</div>
    </div>
    <a href="<?= url('admin/usuarios') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<?php foreach ($perfis as $perfil): ?>
    <?php $perfilId = (int) $perfil['id']; ?>
    <div class="card-soft mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-shield-check me-2"></i><?= e($perfil['nome']) ?></span>
            <span class="text-muted-2" style="font-size:.8rem">
                <?= count(array_filter(array_keys($mapa[$perfilId] ?? []))) ?> permissoes
            </span>
        </div>
        <form method="post" action="<?= url('admin/usuarios/perfis/' . $perfilId) ?>">
            <?= csrf_field() ?>
            <div class="card-body">
                <?php if (!empty($perfil['descricao'])): ?>
                    <p class="text-muted-2 mb-3"><?= e($perfil['descricao']) ?></p>
                <?php endif; ?>
                <div class="row g-3">
                    <?php foreach ($grupos as $modulo => $permissoes): ?>
                        <div class="col-md-6 col-xl-4">
                            <div class="border rounded-3 p-3 h-100">
                                <div class="fw-semibold mb-2 text-primary" style="font-size:.85rem"><?= e(ucfirst(str_replace('_', ' ', $modulo))) ?></div>
                                <?php foreach ($permissoes as $permissao): ?>
                                    <?php $marcado = isset($mapa[$perfilId][(int) $permissao['id']]); ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="permissoes[]" value="<?= (int) $permissao['id'] ?>" id="perm_<?= $perfilId ?>_<?= (int) $permissao['id'] ?>" <?= $marcado ? 'checked' : '' ?> <?= !can('usuarios.gerenciar') ? 'disabled' : '' ?>>
                                        <label class="form-check-label" for="perm_<?= $perfilId ?>_<?= (int) $permissao['id'] ?>" style="font-size:.88rem"><?= e($permissao['nome']) ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php if (can('usuarios.gerenciar')): ?>
                <div class="card-body border-top pt-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Salvar permissoes de <?= e($perfil['nome']) ?></button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endforeach; ?>
