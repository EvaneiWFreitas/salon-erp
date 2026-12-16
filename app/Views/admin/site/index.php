<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Conteudo do site</h1>
        <div class="page-sub">Depoimentos exibidos na pagina publica. Galeria, carrossel e imagens de fundo tem paginas proprias no menu.</div>
    </div>
    <a href="<?= url('') ?>" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i> Ver site</a>
</div>

<ul class="nav nav-tabs nav-tabs-soft mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-depoimentos" type="button">Depoimentos</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-depoimentos">
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="card-soft">
                    <div class="card-header"><i class="bi bi-chat-quote me-2"></i>Novo depoimento</div>
                    <div class="card-body">
                        <?php if (can('site.gerenciar')): ?>
                            <form method="post" action="<?= url('admin/site/depoimentos') ?>" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div class="mb-3">
                                    <label class="form-label" for="nome">Nome *</label>
                                    <input type="text" class="form-control" id="nome" name="nome" required maxlength="100">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="nota">Nota</label>
                                    <select class="form-select" id="nota" name="nota">
                                        <?php for ($i = 5; $i >= 1; $i--): ?>
                                            <option value="<?= $i ?>"><?= $i ?> estrela<?= $i > 1 ? 's' : '' ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="texto">Depoimento *</label>
                                    <textarea class="form-control" id="texto" name="texto" rows="4" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label" for="foto">Foto (opcional)</label>
                                    <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="aprovado" name="aprovado" value="1" checked>
                                    <label class="form-check-label" for="aprovado">Aprovado (visivel no site)</label>
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Cadastrar depoimento</button>
                            </form>
                        <?php else: ?>
                            <div class="text-muted-2">Voce nao tem permissao para gerenciar o site.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-soft">
                    <div class="card-header">Depoimentos cadastrados</div>
                    <div class="card-body">
                        <?php foreach ($depoimentos as $d): ?>
                            <div class="d-flex gap-3 py-3 border-bottom">
                                <?php if (!empty($d['foto'])): ?>
                                    <img src="<?= e(upload_url($d['foto'])) ?>" alt="" class="rounded-circle" style="width:48px;height:48px;object-fit:cover">
                                <?php else: ?>
                                    <span class="avatar-initials"><?= e(mb_strtoupper(mb_substr($d['nome'], 0, 1))) ?></span>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <div class="fw-semibold"><?= e($d['nome']) ?></div>
                                        <div class="text-warning">
                                            <?php for ($i = 0; $i < 5; $i++): ?><i class="bi <?= $i < (int) $d['nota'] ? 'bi-star-fill' : 'bi-star' ?>"></i><?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="text-muted-2" style="font-size:.86rem"><?= e(mb_strimwidth((string) $d['texto'], 0, 200, '...')) ?></div>
                                    <div class="d-flex align-items-center gap-2 mt-1">
                                        <span class="badge <?= (int) $d['aprovado'] === 1 ? 'bg-success' : 'bg-secondary' ?>"><?= (int) $d['aprovado'] === 1 ? 'Aprovado' : 'Oculto' ?></span>
                                        <span class="text-muted-2" style="font-size:.72rem"><?= date_br($d['created_at']) ?></span>
                                        <?php if (can('site.gerenciar')): ?>
                                            <form method="post" action="<?= url('admin/site/depoimentos/' . $d['id'] . '/excluir') ?>" class="ms-auto" data-confirm="Excluir este depoimento?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (!$depoimentos): ?><div class="text-muted-2 py-3 text-center">Nenhum depoimento cadastrado.</div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
