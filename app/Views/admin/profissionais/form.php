<?php
$editando = $profissional !== null;
$action = $editando ? url('admin/profissionais/' . $profissional['id']) : url('admin/profissionais');
$selecionados = array_map('intval', $selecionados ?? []);
$val = static fn (string $campo, string $padrao = ''): string => e(old($campo, $profissional[$campo] ?? $padrao));
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar profissional' : 'Novo profissional' ?></h1>
        <div class="page-sub">Dados cadastrais, comissao e servicos habilitados.</div>
    </div>
    <div class="d-flex gap-2">
        <?php if ($editando): ?>
            <a href="<?= url('admin/profissionais/' . $profissional['id'] . '/agenda') ?>" class="btn btn-outline-primary"><i class="bi bi-calendar-week me-1"></i> Agenda</a>
        <?php endif; ?>
        <a href="<?= url('admin/profissionais') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
    </div>
</div>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-person me-2"></i>Dados do profissional</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="nome">Nome completo *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= $val('nome') ?>" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="cpf">CPF</label>
                            <input type="text" class="form-control" id="cpf" name="cpf" value="<?= $val('cpf') ?>" maxlength="14">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="telefone">Telefone</label>
                            <input type="tel" class="form-control" id="telefone" name="telefone" value="<?= $val('telefone') ?>" maxlength="30">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="email">E-mail</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= $val('email') ?>" maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="comissao_percentual">Comissao (%) *</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" id="comissao_percentual" name="comissao_percentual" value="<?= $val('comissao_percentual', '40') ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="endereco">Endereco</label>
                            <input type="text" class="form-control" id="endereco" name="endereco" value="<?= $val('endereco') ?>" maxlength="200">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="especialidades">Especialidades</label>
                            <textarea class="form-control" id="especialidades" name="especialidades" rows="2" placeholder="Ex.: Coloracao, cortes, mechas"><?= $val('especialidades') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-stars me-2"></i>Servicos habilitados</span>
                    <span class="badge badge-soft-primary" id="contadorServicos"><?= count($selecionados) ?> selecionados</span>
                </div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($servicos as $s): ?>
                            <div class="col-md-6">
                                <div class="form-check p-2 ps-4 rounded" style="background:var(--bg)">
                                    <input class="form-check-input" type="checkbox" name="servicos[]" value="<?= (int) $s['id'] ?>" id="servico<?= (int) $s['id'] ?>" <?= in_array((int) $s['id'], $selecionados, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label d-flex justify-content-between" for="servico<?= (int) $s['id'] ?>" style="font-size:.88rem">
                                        <span><?= e($s['nome']) ?></span>
                                        <span class="text-muted-2 ms-2 text-nowrap"><?= money($s['preco']) ?></span>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (!$servicos): ?><div class="text-muted-2">Cadastre servicos antes de vincula-los.</div><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-image me-2"></i>Foto</div>
                <div class="card-body text-center">
                    <?php if ($editando && !empty($profissional['foto'])): ?>
                        <img src="<?= e(upload_url($profissional['foto'])) ?>" alt="Foto" class="mb-3" style="width:130px;height:130px;border-radius:20px;object-fit:cover">
                    <?php else: ?>
                        <div class="feature-icon mx-auto mb-3" style="width:110px;height:110px;font-size:2.4rem;border-radius:24px"><i class="bi bi-person"></i></div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="foto" accept="image/*">
                    <div class="form-text">JPG, PNG ou WebP, ate 5MB.</div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-sliders me-2"></i>Status</div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" value="1" <?= $editando ? ((int) old('ativo', (string) $profissional['ativo']) === 1 ? 'checked' : '') : 'checked' ?>>
                        <label class="form-check-label" for="ativo">Profissional ativo</label>
                    </div>
                    <div class="form-text mt-2">Profissionais inativos nao aparecem no agendamento online.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="<?= url('admin/profissionais') ?>" class="btn btn-outline-primary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar profissional' ?></button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const boxes = document.querySelectorAll('input[name="servicos[]"]');
    const contador = document.getElementById('contadorServicos');
    const refresh = () => {
        const total = Array.from(boxes).filter((b) => b.checked).length;
        if (contador) contador.textContent = total + ' selecionados';
    };
    boxes.forEach((b) => b.addEventListener('change', refresh));
});
</script>
