<?php
$heroTitulo = (string) setting('salon_hero_titulo', 'Realce a sua beleza com quem entende');
$heroSub = (string) setting('salon_hero_subtitulo', 'Tratamentos exclusivos, profissionais especializados e um ambiente pensado para o seu bem-estar.');
$whatsapp = (string) setting('salon_whatsapp', '');
$heroFundos = $heroFundos ?? [];
$servicosDestaque = array_slice($servicos, 0, 6);
$proDestaque = array_slice($profissionais, 0, 4);
?>
<section class="hero<?= $heroFundos ? ' hero-com-fundo' : '' ?>">
    <?php if ($heroFundos): ?>
        <div class="hero-bg" data-hero-bg aria-hidden="true">
            <?php foreach ($heroFundos as $i => $fundo): ?>
                <div class="hero-bg-slide<?= $i === 0 ? ' active' : '' ?>" style="background-image:url('<?= e(upload_url($fundo['imagem'])) ?>')"></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6">
                <span class="hero-eyebrow"><i class="bi bi-stars"></i> <?= e(setting('salon_slogan', 'Beleza que transforma')) ?></span>
                <h1 class="hero-title mt-3"><?= e($heroTitulo) ?></h1>
                <p class="hero-lead mt-3"><?= e($heroSub) ?></p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="<?= url('agendamento') ?>" class="btn btn-primary btn-lg btn-pill">Agendar horario <i class="bi bi-arrow-right ms-1"></i></a>
                    <a href="<?= url('servicos') ?>" class="btn btn-outline-primary btn-lg btn-pill">Ver servicos</a>
                </div>
                <div class="hero-stats mt-5">
                    <div class="stat"><strong><?= count($servicos) ?>+</strong><span>Servicos exclusivos</span></div>
                    <div class="stat"><strong><?= count($profissionais) ?></strong><span>Profissionais</span></div>
                    <div class="stat"><strong>4.9</strong><span>Avaliacao media</span></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-art">
                    <?php if (!empty($carrossel)): $multiSlide = count($carrossel) > 1; ?>
                        <div id="heroCarousel" class="carousel slide carousel-fade hero-carousel"<?= $multiSlide ? ' data-bs-ride="carousel" data-bs-interval="4500"' : '' ?>>
                            <div class="carousel-inner">
                                <?php foreach ($carrossel as $i => $slide): ?>
                                    <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                                        <img src="<?= e(upload_url($slide['imagem'])) ?>" alt="<?= e($slide['titulo'] ?: 'Estudio de beleza') ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($multiSlide): ?>
                                <div class="carousel-indicators">
                                    <?php foreach ($carrossel as $i => $slide): ?>
                                        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
                                    <?php endforeach; ?>
                                </div>
                                <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Anterior</span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Proximo</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php elseif (!empty($galeria[0])): ?>
                        <img src="<?= e(upload_url($galeria[0]['imagem'])) ?>" alt="<?= e($galeria[0]['titulo'] ?? 'Estudio') ?>" class="hero-art-img">
                    <?php endif; ?>
                    <div class="art-badge"><i class="bi bi-star-fill text-warning me-1"></i> Qualidade premiada</div>
                    <div class="art-card">
                        <strong>Agenda aberta</strong>
                        <span>Reserve online em poucos cliques e receba confirmacao no WhatsApp</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-tight">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Nossos servicos</span>
            <h2 class="section-title">Cuidado completo para voce</h2>
            <p class="section-lead">Escolha entre tratamentos de cabelo, estetica, unhas e muito mais.</p>
        </div>
        <div class="row g-4">
            <?php foreach ($servicosDestaque as $servico): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="service-card h-100">
                        <div class="d-flex justify-content-between align-items-start">
                            <h3><?= e($servico['nome']) ?></h3>
                            <span class="price"><?= money($servico['preco']) ?></span>
                        </div>
                        <p class="text-muted-2 mt-2 mb-3"><?= e($servico['descricao'] ?: 'Tratamento realizado por profissional especializado.') ?></p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="duration"><i class="bi bi-clock me-1"></i><?= (int) $servico['duracao_minutos'] ?> min</span>
                            <a href="<?= url('agendamento') ?>" class="btn btn-sm btn-outline-primary btn-pill">Agendar</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$servicosDestaque): ?>
                <div class="col-12"><div class="empty-state"><i class="bi bi-stars"></i>Nenhum servico cadastrado ainda.</div></div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= url('servicos') ?>" class="btn btn-outline-primary btn-pill">Ver todos os servicos</a>
        </div>
    </div>
</section>

<section class="section bg-soft">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="section-eyebrow">Por que nos escolher</span>
                <h2 class="section-title">Uma experiencia de cuidado em cada detalhe</h2>
                <p class="section-lead">Ambiente acolhedor, produtos de alta performance e uma equipe apaixonada pelo que faz.</p>
                <a href="<?= url('agendamento') ?>" class="btn btn-primary btn-pill mt-2">Agendar minha visita</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-sm-6"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-gem"></i></div><h5>Produtos premium</h5><p class="text-muted-2 mb-0">Marcas profissionais selecionadas para resultados duradouros.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-person-check"></i></div><h5>Profissionais experts</h5><p class="text-muted-2 mb-0">Equipe especializada e em constante atualizacao.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-calendar-check"></i></div><h5>Agendamento facil</h5><p class="text-muted-2 mb-0">Reserve online 24 horas e receba confirmacao por WhatsApp.</p></div></div>
                    <div class="col-sm-6"><div class="feature-card h-100"><div class="feature-icon"><i class="bi bi-shield-check"></i></div><h5>Higiene e seguranca</h5><p class="text-muted-2 mb-0">Protocolos rigorosos em todos os atendimentos.</p></div></div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Nossa equipe</span>
            <h2 class="section-title">Profissionais que fazem a diferenca</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($proDestaque as $prof): ?>
                <div class="col-sm-6 col-lg-3">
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
                            <a href="<?= url('agendamento') ?>" class="btn btn-sm btn-outline-primary btn-pill mt-2">Agendar</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$proDestaque): ?>
                <div class="col-12"><div class="empty-state"><i class="bi bi-people"></i>Equipe em atualizacao.</div></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($galeria): ?>
<section class="section bg-soft">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Galeria</span>
            <h2 class="section-title">Inspire-se com nossos resultados</h2>
        </div>
        <div class="row g-3">
            <?php foreach (array_slice($galeria, 0, 8) as $foto): ?>
                <div class="col-6 col-md-3">
                    <div class="gallery-item">
                        <img src="<?= e(upload_url($foto['imagem'])) ?>" alt="<?= e($foto['titulo'] ?? 'Trabalho do estudio') ?>">
                        <?php if (!empty($foto['titulo'])): ?><div class="gallery-caption"><?= e($foto['titulo']) ?></div><?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4"><a href="<?= url('galeria') ?>" class="btn btn-outline-primary btn-pill">Ver galeria completa</a></div>
    </div>
</section>
<?php endif; ?>

<?php if ($depoimentos): ?>
<section class="section">
    <div class="container">
        <div class="text-center mb-5">
            <span class="section-eyebrow">Depoimentos</span>
            <h2 class="section-title">O que nossas clientes dizem</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($depoimentos as $dep): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="testimonial-card h-100">
                        <div class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi bi-star<?= $i <= (int) $dep['nota'] ? '-fill' : '' ?>"></i><?php endfor; ?>
                        </div>
                        <p>"<?= e($dep['texto']) ?>"</p>
                        <div class="testimonial-author">
                            <span class="avatar"><?= e(mb_strtoupper(mb_substr($dep['nome'], 0, 1))) ?></span>
                            <div><strong><?= e($dep['nome']) ?></strong><small>Cliente</small></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-tight">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <h2 class="mb-2">Pronta para renovar o seu visual?</h2>
                    <p class="mb-0 opacity-75">Agende seu horario online e garanta o melhor atendimento. Confirmacao imediata pelo WhatsApp.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= url('agendamento') ?>" class="btn btn-gold btn-lg btn-pill">Agendar agora</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="section-eyebrow">Horarios</span>
                <h2 class="section-title">Venha nos visitar</h2>
                <p class="section-lead"><?= e(setting('salon_endereco', '')) ?><?= setting('salon_numero') ? ', ' . e(setting('salon_numero')) : '' ?><?= setting('salon_bairro') ? ' - ' . e(setting('salon_bairro')) : '' ?><?= setting('salon_cidade') ? ', ' . e(setting('salon_cidade')) : '' ?></p>
                <?php if ($whatsapp !== ''): ?>
                    <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Gostaria de informacoes.')) ?>" class="btn btn-outline-primary btn-pill" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i> Falar no WhatsApp</a>
                <?php endif; ?>
            </div>
            <div class="col-lg-7">
                <div class="card-soft"><div class="card-body">
                    <table class="table mb-0">
                        <tbody>
                        <?php
                        $mapaDias = [0 => 'Domingo', 1 => 'Segunda-feira', 2 => 'Terca-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sabado'];
                        foreach ($horarios as $h):
                            $dia = $mapaDias[(int) $h['dia_semana']] ?? (string) $h['dia_semana'];
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= e($dia) ?></td>
                                <td class="text-end text-muted-2">
                                    <?= (int) $h['ativo'] === 1 ? hora_br($h['abre']) . ' as ' . hora_br($h['fecha']) : 'Fechado' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$horarios): ?>
                            <tr><td class="text-muted-2">Consulte horarios pelo WhatsApp.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div></div>
            </div>
        </div>
    </div>
</section>
