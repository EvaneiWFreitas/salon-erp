<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Galeria</div>
        <h1>Galeria de resultados</h1>
        <p>Uma selecao de transformacoes e momentos especiais realizados no nosso estudio.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-3">
            <?php foreach ($galeria as $foto): ?>
                <div class="col-6 col-md-4">
                    <a class="gallery-item" href="<?= e(upload_url($foto['imagem'])) ?>" data-lightbox data-lightbox-caption="<?= e($foto['titulo'] ?? '') ?>">
                        <img src="<?= e(upload_url($foto['imagem'])) ?>" alt="<?= e($foto['titulo'] ?? 'Trabalho do estudio') ?>" loading="lazy">
                        <span class="gallery-zoom"><i class="bi bi-arrows-fullscreen"></i></span>
                        <?php if (!empty($foto['titulo'])): ?>
                            <span class="gallery-caption"><?= e($foto['titulo']) ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
            <?php if (!$galeria): ?>
                <div class="col-12"><div class="empty-state"><i class="bi bi-images"></i>Em breve novas fotos no nosso portfolio.</div></div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-5">
            <p class="text-muted-2">Gostou do que viu? Agende seu atendimento e faca parte da nossa galeria.</p>
            <a href="<?= url('agendamento') ?>" class="btn btn-primary btn-lg btn-pill">Quero agendar</a>
        </div>
    </div>
</section>

<div class="lightbox" data-lightbox-root aria-hidden="true">
    <button type="button" class="lightbox-btn lightbox-close" data-lightbox-close aria-label="Fechar visualizacao"><i class="bi bi-x-lg"></i></button>
    <button type="button" class="lightbox-btn lightbox-prev" data-lightbox-prev aria-label="Imagem anterior"><i class="bi bi-chevron-left"></i></button>
    <figure class="lightbox-figure" role="dialog" aria-modal="true" aria-label="Imagem ampliada da galeria">
        <img data-lightbox-img src="" alt="">
        <figcaption>
            <span data-lightbox-caption></span>
            <span class="lightbox-count" data-lightbox-count></span>
        </figcaption>
    </figure>
    <button type="button" class="lightbox-btn lightbox-next" data-lightbox-next aria-label="Proxima imagem"><i class="bi bi-chevron-right"></i></button>
</div>
