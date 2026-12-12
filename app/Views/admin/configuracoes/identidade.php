<?php
$v = function (string $chave) use ($cfg): string {
    return (string) ($cfg[$chave] ?? '');
};
$logo = $v('salon_logo');
$favicon = $v('salon_favicon');
$nomeSalao = $v('salon_nome') !== '' ? $v('salon_nome') : 'Studio Bella';
$gerenciar = can('configuracoes.gerenciar');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Identidade Visual</h1>
        <div class="page-sub">Logotipo exibido no menu do painel e icone da aba do navegador.</div>
    </div>
    <a href="<?= url('admin/configuracoes') ?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i> Voltar para configuracoes</a>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-soft h-100">
            <div class="card-header"><i class="bi bi-image me-2"></i>Logotipo do menu</div>
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?php if ($logo !== ''): ?>
                        <img src="<?= e(upload_url($logo)) ?>" alt="Logotipo atual" style="width:72px;height:72px;border-radius:18px;object-fit:cover;background:rgba(112,40,216,.08)">
                    <?php else: ?>
                        <span class="brand-mark brand-mark-lg">B</span>
                    <?php endif; ?>
                    <div class="text-muted-2" style="font-size:.85rem">
                        Aparece no topo do menu lateral do painel, no site publico e na tela de login.
                    </div>
                </div>

                <?php if ($gerenciar): ?>
                    <form method="post" action="<?= url('admin/configuracoes/identidade') ?>" enctype="multipart/form-data" class="mt-auto">
                        <?= csrf_field() ?>
                        <label class="form-label" for="salon_logo">Enviar novo logotipo</label>
                        <input type="file" class="form-control mb-2" id="salon_logo" name="salon_logo" accept="image/png,image/jpeg,image/webp,image/gif" required>
                        <div class="form-text mb-3">PNG, JPG, WEBP ou GIF, ate 5MB. Recomendado: imagem quadrada.</div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Enviar logotipo</button>
                    </form>
                    <?php if ($logo !== ''): ?>
                        <form method="post" action="<?= url('admin/configuracoes/identidade/remover') ?>" class="mt-2" data-confirm="Remover o logotipo atual?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="campo" value="salon_logo">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Remover logotipo</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-soft h-100">
            <div class="card-header"><i class="bi bi-window me-2"></i>Icone do navegador (favicon)</div>
            <div class="card-body d-flex flex-column">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?php $favIcone = $favicon !== '' ? $favicon : $logo; ?>
                    <?php if ($favIcone !== ''): ?>
                        <img src="<?= e(upload_url($favIcone)) ?>" alt="Icone atual" style="width:72px;height:72px;border-radius:18px;object-fit:cover;background:rgba(112,40,216,.08)">
                    <?php else: ?>
                        <span class="brand-mark brand-mark-lg">B</span>
                    <?php endif; ?>
                    <div class="text-muted-2" style="font-size:.85rem">
                        Exibido na aba/barra de status do navegador.
                        <?php if ($favicon === '' && $logo !== ''): ?>Usando o logotipo como icone enquanto nenhum favicon for enviado.<?php endif; ?>
                    </div>
                </div>

                <?php if ($gerenciar): ?>
                    <form method="post" action="<?= url('admin/configuracoes/identidade') ?>" enctype="multipart/form-data" class="mt-auto">
                        <?= csrf_field() ?>
                        <label class="form-label" for="salon_favicon">Enviar novo icone</label>
                        <input type="file" class="form-control mb-2" id="salon_favicon" name="salon_favicon" accept="image/png,image/jpeg,image/webp,image/gif" required>
                        <div class="form-text mb-3">PNG, JPG, WEBP ou GIF, ate 5MB. Recomendado: imagem quadrada pequena (ex.: 64x64).</div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Enviar icone</button>
                    </form>
                    <?php if ($favicon !== ''): ?>
                        <form method="post" action="<?= url('admin/configuracoes/identidade/remover') ?>" class="mt-2" data-confirm="Remover o icone atual?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="campo" value="salon_favicon">
                            <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i> Remover icone</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="card-soft">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <span class="stat-icon bg-primary-soft"><i class="bi bi-eye"></i></span>
                <div>
                    <div class="fw-semibold">Pre-visualizacao do menu</div>
                    <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded-3" style="background:linear-gradient(135deg,#241533,#2f1a45);width:max-content;max-width:100%">
                        <?php if ($logo !== ''): ?>
                            <img src="<?= e(upload_url($logo)) ?>" alt="Logo" style="width:36px;height:36px;border-radius:11px;object-fit:cover">
                        <?php else: ?>
                            <span class="brand-mark" style="width:36px;height:36px;border-radius:11px;font-size:1rem">B</span>
                        <?php endif; ?>
                        <span class="text-white" style="font-family:var(--font-display);font-size:1.05rem"><?= e($nomeSalao) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
