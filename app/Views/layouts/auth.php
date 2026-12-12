<?php
$nomeSalao = (string) setting('salon_nome', 'Studio Bella');
$logo = (string) setting('salon_logo', '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($titulo ?? 'Acesso') ?> | <?= e($nomeSalao) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
    <?php require BASE_PATH . '/app/Views/partials/favicon.php'; ?>
</head>
<body class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand">
            <?php if ($logo !== ''): ?>
                <img src="<?= e(upload_url($logo)) ?>" alt="<?= e($nomeSalao) ?>" style="height:56px;border-radius:14px;object-fit:cover">
            <?php else: ?>
                <span class="brand-mark brand-mark-lg">B</span>
            <?php endif; ?>
            <h1><?= e($nomeSalao) ?></h1>
            <p><?= e(setting('salon_slogan', 'Beleza que transforma')) ?></p>
        </div>

        <div class="auth-card">
            <div class="flash-stack"><?php require BASE_PATH . '/app/Views/partials/flash.php'; ?></div>
            <?= $content ?>
        </div>

        <div class="auth-foot">
            <a href="<?= url('/') ?>"><i class="bi bi-arrow-left me-1"></i>Voltar ao site</a>
            <span class="text-muted-2">&middot;</span>
            <span>ERP <?= e($nomeSalao) ?></span>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
