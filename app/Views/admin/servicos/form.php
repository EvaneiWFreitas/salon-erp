<?php
$editando = $servico !== null;
$action = $editando ? url('admin/servicos/' . $servico['id']) : url('admin/servicos');
$selecionados = array_map('intval', $selecionados ?? []);
$val = static fn (string $campo, string $padrao = ''): string => e(old($campo, $servico[$campo] ?? $padrao));
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar servico' : 'Novo servico' ?></h1>
        <div class="page-sub">Preco, duracao e profissionais habilitados.</div>
    </div>
    <a href="<?= url('admin/servicos') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-stars me-2"></i>Dados do servico</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="nome">Nome *</label>
                            <input type="text" class="form-control" id="nome" name="nome" value="<?= $val('nome') ?>" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="categoria_id">Categoria *</label>
                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                <option value="">Selecione</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) old('categoria_id', (string) ($servico['categoria_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="preco">Preco (R$) *</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="preco" name="preco" value="<?= $val('preco', '0.00') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="duracao_minutos">Duracao (min) *</label>
                            <input type="number" min="5" step="5" class="form-control" id="duracao_minutos" name="duracao_minutos" value="<?= $val('duracao_minutos', '30') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="comissao_percentual">Comissao (%)</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" id="comissao_percentual" name="comissao_percentual" value="<?= $val('comissao_percentual') ?>" placeholder="Padrao do profissional">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="descricao">Descricao</label>
                            <textarea class="form-control" id="descricao" name="descricao" rows="3"><?= $val('descricao') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-person-check me-2"></i>Profissionais habilitados</div>
                <div class="card-body">
                    <div class="row g-2">
                        <?php foreach ($profissionais as $p): ?>
                            <div class="col-md-6">
                                <div class="form-check p-2 ps-4 rounded" style="background:var(--bg)">
                                    <input class="form-check-input" type="checkbox" name="profissionais[]" value="<?= (int) $p['id'] ?>" id="prof<?= (int) $p['id'] ?>" <?= in_array((int) $p['id'], $selecionados, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="prof<?= (int) $p['id'] ?>" style="font-size:.88rem"><?= e($p['nome']) ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$profissionais): ?><div class="text-muted-2">Nenhum profissional ativo.</div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-image me-2"></i>Imagem</div>
                <div class="card-body text-center">
                    <?php if ($editando && !empty($servico['foto'])): ?>
                        <img src="<?= e(upload_url($servico['foto'])) ?>" alt="" class="mb-3" style="width:100%;height:150px;object-fit:cover;border-radius:14px">
                    <?php else: ?>
                        <div class="feature-icon mx-auto mb-3"><i class="bi bi-stars"></i></div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="foto" accept="image/*">
                    <div class="form-text">JPG, PNG ou WebP, ate 5MB.</div>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-header"><i class="bi bi-sliders me-2"></i>Status</div>
                <div class="card-body">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" value="1" <?= $editando ? ((int) old('ativo', (string) $servico['ativo']) === 1 ? 'checked' : '') : 'checked' ?>>
                        <label class="form-check-label" for="ativo">Servico ativo</label>
                    </div>
                    <div class="form-text mt-2">Servicos inativos nao aparecem no site nem no agendamento.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="<?= url('admin/servicos') ?>" class="btn btn-outline-primary">Cancelar</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Cadastrar servico' ?></button>
    </div>
</form>
