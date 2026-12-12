<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Servicos</div>
        <h1>Servicos e precos</h1>
        <p>Tratamentos completos para cabelo, estetica e unhas, com produtos profissionais e atendimento personalizado.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php foreach ($categorias as $categoria): ?>
            <?php
            $doGrupo = array_values(array_filter($servicos, static fn (array $s): bool => (int) $s['categoria_id'] === (int) $categoria['id']));
            if (!$doGrupo) {
                continue;
            }
            ?>
            <div class="mb-5">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="section-eyebrow"><?= e($categoria['nome']) ?></span>
                </div>
                <?php if (!empty($categoria['descricao'])): ?>
                    <p class="text-muted-2 mb-3"><?= e($categoria['descricao']) ?></p>
                <?php endif; ?>
                <div class="row g-3">
                    <?php foreach ($doGrupo as $servico): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="service-card h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h3><?= e($servico['nome']) ?></h3>
                                    <span class="price text-nowrap"><?= money($servico['preco']) ?></span>
                                </div>
                                <p class="text-muted-2 mt-2 mb-3"><?= e($servico['descricao'] ?: 'Servico profissional realizado por especialista.') ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-auto">
                                    <span class="duration"><i class="bi bi-clock me-1"></i><?= (int) $servico['duracao_minutos'] ?> min</span>
                                    <a href="<?= url('agendamento') ?>" class="btn btn-sm btn-primary btn-pill">Agendar</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php
        $semCategoria = array_values(array_filter($servicos, static fn (array $s): bool => empty($s['categoria_id'])));
        if ($semCategoria):
        ?>
            <div class="mb-5">
                <span class="section-eyebrow">Outros servicos</span>
                <div class="row g-3 mt-1">
                    <?php foreach ($semCategoria as $servico): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="service-card h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <h3><?= e($servico['nome']) ?></h3>
                                    <span class="price text-nowrap"><?= money($servico['preco']) ?></span>
                                </div>
                                <p class="text-muted-2 mt-2 mb-3"><?= e($servico['descricao'] ?: 'Servico profissional realizado por especialista.') ?></p>
                                <a href="<?= url('agendamento') ?>" class="btn btn-sm btn-primary btn-pill mt-auto align-self-start">Agendar</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$servicos): ?>
            <div class="empty-state"><i class="bi bi-stars"></i>Em breve novos servicos. Fale conosco pelo WhatsApp.</div>
        <?php endif; ?>

        <div class="cta-band mt-4">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="mb-2">Nao encontrou o que procura?</h2>
                    <p class="mb-0 opacity-75">Fale com nossa equipe e monte um pacote personalizado para voce.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= url('contato') ?>" class="btn btn-gold btn-lg btn-pill">Falar com a equipe</a>
                </div>
            </div>
        </div>
    </div>
</section>
