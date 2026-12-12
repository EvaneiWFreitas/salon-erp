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
                    <a class="gallery-item" href="<?= e(upload_url($foto['imagem'])) ?>" target="_blank" rel="noopener">
                        <img src="<?= e(upload_url($foto['imagem'])) ?>" alt="<?= e($foto['titulo'] ?? 'Trabalho do estudio') ?>" loading="lazy">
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
