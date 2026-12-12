<?php
$nomeSalao = (string) setting('salon_nome', 'Studio Bella');
$codigo = $codigo ?? (http_response_code() ?: 500);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo ?? 'Erro') ?> | <?= e($nomeSalao) ?></title>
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
            <span class="brand-mark brand-mark-lg">B</span>
            <h1><?= e($nomeSalao) ?></h1>
            <p>Estudio de beleza e estetica</p>
        </div>
        <div class="auth-card text-center">
            <div class="error-code"><?= e((string) $codigo) ?></div>
            <h2 class="mb-2"><?= e($titulo ?? 'Ocorreu um erro') ?></h2>
            <p class="text-muted-2 mb-4"><?= e($mensagem ?? 'Nao foi possivel concluir esta operacao.') ?></p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= url('/') ?>" class="btn btn-primary btn-pill"><i class="bi bi-house me-1"></i> Ir para o inicio</a>
                <a href="javascript:history.back()" class="btn btn-outline-primary btn-pill"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
            </div>
        </div>
        <div class="auth-foot">
            <a href="<?= url('admin/login') ?>">Acessar o painel</a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
