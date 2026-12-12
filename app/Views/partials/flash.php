<?php foreach (pull_flashes() as $flash): ?>
    <?php
    $tipo = (string) ($flash['type'] ?? 'info');
    $icones = [
        'success' => 'bi-check-circle',
        'danger' => 'bi-exclamation-octagon',
        'warning' => 'bi-exclamation-triangle',
        'info' => 'bi-info-circle',
    ];
    $icone = $icones[$tipo] ?? 'bi-info-circle';
    ?>
    <div class="alert alert-<?= e($tipo) ?> alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi <?= $icone ?> me-2"></i><?= e($flash['message'] ?? '') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endforeach; ?>
