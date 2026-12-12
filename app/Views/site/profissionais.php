<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Profissionais</div>
        <h1>Nossa equipe</h1>
        <p>Profissionais apaixonados pelo que fazem, sempre prontos para realcar a sua melhor versao.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4">
            <?php foreach ($profissionais as $prof): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="pro-card h-100">
                        <div class="pro-avatar">
                            <?php if (!empty($prof['foto'])): ?>
                                <img src="<?= e(upload_url($prof['foto'])) ?>" alt="<?= e($prof['nome']) ?>">
                            <?php else: ?>
                                <span><?= e(mb_strtoupper(mb_substr($prof['nome'], 0, 1))) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="pro-body">
                            <h3><?= e($prof['nome']) ?></h3>
                            <div class="pro-spec"><?= e($prof['especialidades'] ?: 'Profissional de beleza') ?></div>
                            <?php if (!empty($prof['servicos'])): ?>
                                <div class="text-muted-2 mt-2" style="font-size:.78rem">
                                    <i class="bi bi-stars me-1"></i><?= e($prof['servicos']) ?>
                                </div>
                            <?php endif; ?>
                            <a href="<?= url('agendamento') ?>" class="btn btn-sm btn-outline-primary btn-pill mt-3">Agendar com <?= e(explode(' ', $prof['nome'])[0]) ?></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$profissionais): ?>
                <div class="col-12"><div class="empty-state"><i class="bi bi-people"></i>Equipe em atualizacao. Em breve novidades.</div></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="mb-2">Quer ser atendida por quem entende?</h2>
                    <p class="mb-0 opacity-75">Escolha sua profissional favorita e reserve online. Confirmacao rapida pelo WhatsApp.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= url('agendamento') ?>" class="btn btn-gold btn-lg btn-pill">Agendar horario</a>
                </div>
            </div>
        </div>
    </div>
</section>
