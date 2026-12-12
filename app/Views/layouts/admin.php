<?php
$u = auth_user();
$nomeSalao = (string) setting('salon_nome', 'Studio Bella');
$logo = (string) setting('salon_logo', '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($titulo ?? 'Painel') ?> | <?= e($nomeSalao) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <?php require BASE_PATH . '/app/Views/partials/favicon.php'; ?>
</head>
<body class="admin-body">
    <?php require BASE_PATH . '/app/Views/partials/sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-primary btn-icon sidebar-toggle" type="button" data-sidebar-toggle aria-label="Abrir menu">
                    <i class="bi bi-list"></i>
                </button>
                <div>
                    <h1 class="topbar-title"><?= e($titulo ?? 'Painel') ?></h1>
                    <div class="topbar-sub"><?= e($nomeSalao) ?> &middot; <?= e(date('d/m/Y')) ?></div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= url('/') ?>" target="_blank" class="btn btn-sm btn-outline-primary d-none d-md-inline-flex">
                    <i class="bi bi-box-arrow-up-right me-1"></i> Ver site
                </a>
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-2 py-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <?php if ($logo !== ''): ?>
                            <img src="<?= e(upload_url($logo)) ?>" alt="Logo" class="avatar-sm">
                        <?php else: ?>
                            <span class="avatar-initials"><?= e(mb_strtoupper(mb_substr((string) ($u['nome'] ?? 'U'), 0, 1))) ?></span>
                        <?php endif; ?>
                        <span class="d-none d-sm-inline text-start">
                            <span class="d-block fw-semibold" style="font-size:.82rem;line-height:1.1"><?= e($u['nome'] ?? '') ?></span>
                            <span class="d-block text-muted-2" style="font-size:.7rem"><?= e($u['perfil_nome'] ?? '') ?></span>
                        </span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                        <li><a class="dropdown-item" href="<?= url('admin/configuracoes#tab-seguranca') ?>"><i class="bi bi-key me-2"></i>Alterar senha</a></li>
                        <li><a class="dropdown-item" href="<?= url('/') ?>" target="_blank"><i class="bi bi-globe me-2"></i>Site publico</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="post" action="<?= url('admin/logout') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sair</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="admin-content">
            <div class="flash-stack"><?php require BASE_PATH . '/app/Views/partials/flash.php'; ?></div>
            <?= $content ?>
        </main>

        <footer class="admin-footer d-flex justify-content-between flex-wrap gap-2">
            <span>&copy; <?= date('Y') ?> <?= e($nomeSalao) ?>. Todos os direitos reservados.</span>
            <span>ERP de gestao para saloes &middot; v1.0</span>
        </footer>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
    <?= $scripts ?? '' ?>
</body>
</html>
