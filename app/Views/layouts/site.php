<?php
$nomeSalao = (string) setting('salon_nome', 'Studio Bella');
$slogan = (string) setting('salon_slogan', 'Beleza que transforma');
$logo = (string) setting('salon_logo', '');
$whatsapp = (string) setting('salon_whatsapp', '');
$telefone = (string) setting('salon_telefone', '');
$email = (string) setting('salon_email', '');
$endereco = trim((string) setting('salon_endereco', '') . ', ' . (string) setting('salon_numero', ''));
$bairro = (string) setting('salon_bairro', '');
$cidade = (string) setting('salon_cidade', '');
$estado = (string) setting('salon_estado', '');
$instagram = (string) setting('salon_instagram', '');
$facebook = (string) setting('salon_facebook', '');
$current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isPage = static fn (string $segment): string => str_contains($current, '/' . $segment) ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="description" content="<?= e($slogan !== '' ? $slogan : 'Salao de beleza e estetica') ?>">
    <title><?= e($titulo ?? $nomeSalao) ?> | <?= e($nomeSalao) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <?php require BASE_PATH . '/app/Views/partials/favicon.php'; ?>
</head>
<body class="site-body">
    <nav class="navbar navbar-expand-lg site-navbar sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('/') ?>">
                <?php if ($logo !== ''): ?>
                    <img src="<?= e(upload_url($logo)) ?>" alt="<?= e($nomeSalao) ?>" style="height:44px;border-radius:12px;object-fit:cover">
                <?php else: ?>
                    <span class="brand-mark">B</span>
                <?php endif; ?>
                <span class="brand-text"><?= e($nomeSalao) ?></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="Abrir menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="siteNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link <?= rtrim($current, '/') === rtrim(url('/'), '/') ? 'active' : '' ?>" href="<?= url('/') ?>">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link <?= $isPage('servicos') ?>" href="<?= url('servicos') ?>">Servicos</a></li>
                    <li class="nav-item"><a class="nav-link <?= $isPage('profissionais') ?>" href="<?= url('profissionais') ?>">Profissionais</a></li>
                    <li class="nav-item"><a class="nav-link <?= $isPage('galeria') ?>" href="<?= url('galeria') ?>">Galeria</a></li>
                    <li class="nav-item"><a class="nav-link <?= $isPage('contato') ?>" href="<?= url('contato') ?>">Contato</a></li>
                    <li class="nav-item"><a class="nav-link <?= $isPage('consultar') ?>" href="<?= url('consultar') ?>">Consultar agendamento</a></li>
                </ul>
                <div class="d-flex gap-2">
                    <?php if ($whatsapp !== ''): ?>
                        <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Gostaria de mais informacoes.')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-pill d-none d-xl-inline-flex" title="Fale conosco no WhatsApp">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                    <?php endif; ?>
                    <a href="<?= url('agendamento') ?>" class="btn btn-primary btn-pill" title="Agendar novo horario">
                        <i class="bi bi-calendar-event"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main>
        <?php require BASE_PATH . '/app/Views/partials/flash.php'; ?>
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <?php if ($logo !== ''): ?>
                            <img src="<?= e(upload_url($logo)) ?>" alt="<?= e($nomeSalao) ?>" style="height:46px;border-radius:12px;object-fit:cover">
                        <?php else: ?>
                            <span class="brand-mark">B</span>
                        <?php endif; ?>
                        <span class="brand-text text-white"><?= e($nomeSalao) ?></span>
                    </div>
                    <p class="footer-text"><?= e($slogan) ?>. Um espaco dedicado ao cuidado, bem-estar e autoestima, com profissionais especializados e atendimento personalizado.</p>
                    <div class="d-flex gap-2 mt-3">
                        <?php if ($instagram !== ''): ?>
                            <a class="social-btn" href="<?= e($instagram) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <?php endif; ?>
                        <?php if ($facebook !== ''): ?>
                            <a class="social-btn" href="<?= e($facebook) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <?php endif; ?>
                        <?php if ($whatsapp !== ''): ?>
                            <a class="social-btn" href="<?= e(whatsapp_link($whatsapp, 'Ola!')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <h6 class="footer-title">Navegacao</h6>
                    <ul class="footer-links">
                        <li><a href="<?= url('servicos') ?>">Servicos</a></li>
                        <li><a href="<?= url('profissionais') ?>">Profissionais</a></li>
                        <li><a href="<?= url('galeria') ?>">Galeria</a></li>
                        <li><a href="<?= url('agendamento') ?>">Agendamento</a></li>
                        <li><a href="<?= url('consultar') ?>">Consultar horario</a></li>
                    </ul>
                </div>
                <div class="col-6 col-lg-3">
                    <h6 class="footer-title">Contato</h6>
                    <ul class="footer-links footer-contact">
                        <?php if ($endereco !== ','): ?>
                            <li><i class="bi bi-geo-alt"></i><span><?= e(trim($endereco)) ?><?= $bairro !== '' ? ' - ' . e($bairro) : '' ?><?= $cidade !== '' ? ', ' . e($cidade) . ($estado !== '' ? '/' . e($estado) : '') : '' ?></span></li>
                        <?php endif; ?>
                        <?php if ($telefone !== ''): ?>
                            <li><i class="bi bi-telephone"></i><span><?= e($telefone) ?></span></li>
                        <?php endif; ?>
                        <?php if ($whatsapp !== ''): ?>
                            <li><i class="bi bi-whatsapp"></i><span><?= e($whatsapp) ?></span></li>
                        <?php endif; ?>
                        <?php if ($email !== ''): ?>
                            <li><i class="bi bi-envelope"></i><span><?= e($email) ?></span></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h6 class="footer-title">Horario de atendimento</h6>
                    <ul class="footer-links footer-hours">
                        <li><span>Segunda a sexta</span><strong>09:00 - 19:00</strong></li>
                        <li><span>Sabado</span><strong>09:00 - 18:00</strong></li>
                        <li><span>Domingo</span><strong>Fechado</strong></li>
                    </ul>
                    <a href="<?= url('agendamento') ?>" class="btn btn-accent btn-pill w-100 mt-3">Agendar agora</a>
                </div>
            </div>
            <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
                <span>&copy; <?= date('Y') ?> <?= e($nomeSalao) ?>. Todos os direitos reservados.</span>
                <span>
                    <a href="<?= url('politica-de-privacidade') ?>">Politica de privacidade</a>
                    <span class="mx-2">|</span>
                    <a href="<?= url('admin/login') ?>">Area restrita</a>
                </span>
            </div>
        </div>
    </footer>

    <?php if ($whatsapp !== ''): ?>
        <a class="whatsapp-float" href="<?= e(whatsapp_link($whatsapp, 'Ola! Gostaria de agendar um horario.')) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp">
            <i class="bi bi-whatsapp"></i>
        </a>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/booking.js') ?>"></script>
    <?= $scripts ?? '' ?>
</body>
</html>
