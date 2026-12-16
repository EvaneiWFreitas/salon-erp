<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Carrossel</h1>
        <div class="page-sub">Imagens exibidas no carrossel da pagina inicial do site.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/site') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i> Conteudo do site</a>
        <a href="<?= url('') ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i> Ver site</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-images me-2"></i>Enviar imagem</div>
            <div class="card-body">
                <?php if (can('site.gerenciar')): ?>
                    <form method="post" action="<?= url('admin/site/carrossel') ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="imagem">Imagem *</label>
                            <input type="file" class="form-control" id="imagem" name="imagem" accept="image/png,image/jpeg,image/webp,image/gif" required>
                            <div class="form-text">PNG, JPG, WEBP ou GIF, ate 5MB. Recomendado: imagem horizontal (ex.: 1200x800).</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="titulo">Titulo (texto alternativo)</label>
                            <input type="text" class="form-control" id="titulo" name="titulo" maxlength="160">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="ordem">Ordem</label>
                            <input type="number" class="form-control" id="ordem" name="ordem" value="0">
                            <div class="form-text">Menor valor aparece primeiro.</div>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="ativo" name="ativo" value="1" checked>
                            <label class="form-check-label" for="ativo">Visivel no site</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-upload me-1"></i> Enviar imagem</button>
                    </form>
                <?php else: ?>
                    <div class="text-muted-2">Voce nao tem permissao para gerenciar o carrossel.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-soft mt-3">
            <div class="card-body d-flex gap-3">
                <span class="stat-icon bg-primary-soft mb-0"><i class="bi bi-info-circle"></i></span>
                <div class="text-muted-2" style="font-size:.85rem">
                    O carrossel aparece no topo da pagina inicial com o titulo <strong>"Sua beleza merece um estudio exclusivo"</strong> e o selo <strong>"Beleza que valoriza a sua essencia"</strong>. Somente imagens ativas sao exibidas.
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Imagens do carrossel</span>
                <span class="badge badge-soft-primary"><?= count($imagens) ?> <?= count($imagens) === 1 ? 'imagem' : 'imagens' ?></span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($imagens as $img): ?>
                        <div class="col-sm-6 col-xl-4">
                            <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column">
                                <img src="<?= e(upload_url($img['imagem'])) ?>" alt="<?= e($img['titulo'] ?: '') ?>" style="width:100%;height:140px;object-fit:cover">
                                <div class="p-2 d-flex flex-column flex-grow-1">
                                    <div class="fw-semibold" style="font-size:.85rem"><?= e($img['titulo'] ?: 'Sem titulo') ?></div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <div class="d-flex gap-1">
                                            <span class="badge <?= (int) $img['ativo'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $img['ativo'] === 1 ? 'Ativo' : 'Oculto' ?></span>
                                            <span class="badge badge-soft-secondary">Ordem <?= (int) $img['ordem'] ?></span>
                                        </div>
                                    </div>
                                    <?php if (can('site.gerenciar')): ?>
                                        <div class="d-flex gap-1 mt-2">
                                            <button class="btn btn-sm btn-outline-primary flex-grow-1" type="button" data-bs-toggle="collapse" data-bs-target="#edit-carrossel-<?= (int) $img['id'] ?>" aria-expanded="false" aria-controls="edit-carrossel-<?= (int) $img['id'] ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form method="post" action="<?= url('admin/site/carrossel/' . $img['id'] . '/excluir') ?>" data-confirm="Excluir esta imagem do carrossel?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                        <div class="collapse mt-2" id="edit-carrossel-<?= (int) $img['id'] ?>">
                                            <form method="post" action="<?= url('admin/site/carrossel/' . $img['id']) ?>" enctype="multipart/form-data" class="border-top pt-2">
                                                <?= csrf_field() ?>
                                                <div class="mb-2">
                                                    <label class="form-label" for="titulo-<?= (int) $img['id'] ?>">Titulo</label>
                                                    <input type="text" class="form-control form-control-sm" id="titulo-<?= (int) $img['id'] ?>" name="titulo" value="<?= e($img['titulo'] ?: '') ?>" maxlength="160">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label" for="ordem-<?= (int) $img['id'] ?>">Ordem</label>
                                                    <input type="number" class="form-control form-control-sm" id="ordem-<?= (int) $img['id'] ?>" name="ordem" value="<?= (int) $img['ordem'] ?>">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label" for="nova-imagem-<?= (int) $img['id'] ?>">Substituir imagem</label>
                                                    <input type="file" class="form-control form-control-sm" id="nova-imagem-<?= (int) $img['id'] ?>" name="imagem" accept="image/png,image/jpeg,image/webp,image/gif">
                                                </div>
                                                <div class="form-check form-switch mb-2">
                                                    <input class="form-check-input" type="checkbox" role="switch" id="ativo-<?= (int) $img['id'] ?>" name="ativo" value="1" <?= (int) $img['ativo'] === 1 ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="ativo-<?= (int) $img['id'] ?>">Visivel no site</label>
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if (!$imagens): ?>
                    <div class="empty-state"><i class="bi bi-images"></i>Nenhuma imagem no carrossel. Envie a primeira ao lado.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
