<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static function (array $prefixes) use ($path): bool {
    foreach ($prefixes as $prefix) {
        if ($prefix === '/admin') {
            if (rtrim($path, '/') === '/admin' || rtrim($path, '/') === '/admin/dashboard') {
                return true;
            }
            continue;
        }
        if (str_contains($path, $prefix)) {
            return true;
        }
    }
    return false;
};
$u = auth_user();
$nomeSalao = (string) setting('salon_nome', 'Studio Bella');
$logoMenu = (string) setting('salon_logo', '');
?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <?php if ($logoMenu !== ''): ?>
            <img src="<?= e(upload_url($logoMenu)) ?>" alt="<?= e($nomeSalao) ?>" class="sidebar-logo">
        <?php else: ?>
            <span class="brand-mark">B</span>
        <?php endif; ?>
        <span><?= e($nomeSalao) ?></span>
    </div>
    <div class="sidebar-scroll">
        <a class="sidebar-link <?= $isActive(['/admin']) ? 'active' : '' ?>" href="<?= url('admin') ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <?php if (can('agendamentos.ver') || can('clientes.ver') || can('profissionais.ver') || can('servicos.ver')): ?>
            <div class="sidebar-label">Atendimento</div>
            <?php if (can('agendamentos.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/agendamentos']) ? 'active' : '' ?>" href="<?= url('admin/agendamentos') ?>">
                    <i class="bi bi-calendar3"></i> Agenda
                </a>
            <?php endif; ?>
            <?php if (can('clientes.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/clientes']) ? 'active' : '' ?>" href="<?= url('admin/clientes') ?>">
                    <i class="bi bi-people"></i> Clientes
                </a>
            <?php endif; ?>
            <?php if (can('profissionais.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/profissionais']) ? 'active' : '' ?>" href="<?= url('admin/profissionais') ?>">
                    <i class="bi bi-person-hearts"></i> Profissionais
                </a>
            <?php endif; ?>
            <?php if (can('servicos.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/servicos']) ? 'active' : '' ?>" href="<?= url('admin/servicos') ?>">
                    <i class="bi bi-stars"></i> Servicos
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (can('produtos.ver') || can('fornecedores.ver')): ?>
            <div class="sidebar-label">Comercial e Estoque</div>
            <?php if (can('produtos.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/produtos/vendas']) ? 'active' : '' ?>" href="<?= url('admin/produtos/vendas') ?>">
                    <i class="bi bi-bag-check"></i> Vendas
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/produtos']) && !$isActive(['/admin/produtos/vendas']) ? 'active' : '' ?>" href="<?= url('admin/produtos') ?>">
                    <i class="bi bi-box-seam"></i> Produtos e Estoque
                </a>
            <?php endif; ?>
            <?php if (can('fornecedores.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/fornecedores']) ? 'active' : '' ?>" href="<?= url('admin/fornecedores') ?>">
                    <i class="bi bi-truck"></i> Fornecedores
                </a>
            <?php endif; ?>
            <?php if (can('produtos.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/compras']) ? 'active' : '' ?>" href="<?= url('admin/compras') ?>">
                    <i class="bi bi-box-arrow-in-down"></i> Compras
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (can('financeiro.ver') || can('comissoes.ver')): ?>
            <div class="sidebar-label">Financeiro</div>
            <?php if (can('financeiro.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/financeiro/receber']) || rtrim($path, '/') === '/admin/financeiro' ? 'active' : '' ?>" href="<?= url('admin/financeiro/receber') ?>">
                    <i class="bi bi-arrow-down-circle"></i> Contas a Receber
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/financeiro/pagar']) ? 'active' : '' ?>" href="<?= url('admin/financeiro/pagar') ?>">
                    <i class="bi bi-arrow-up-circle"></i> Contas a Pagar
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/financeiro/despesas']) ? 'active' : '' ?>" href="<?= url('admin/financeiro/despesas') ?>">
                    <i class="bi bi-receipt"></i> Despesas
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/financeiro/caixa']) ? 'active' : '' ?>" href="<?= url('admin/financeiro/caixa') ?>">
                    <i class="bi bi-cash-stack"></i> Caixa
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/financeiro/fluxo']) ? 'active' : '' ?>" href="<?= url('admin/financeiro/fluxo') ?>">
                    <i class="bi bi-graph-up-arrow"></i> Fluxo de Caixa
                </a>
            <?php endif; ?>
            <?php if (can('comissoes.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/comissoes']) ? 'active' : '' ?>" href="<?= url('admin/comissoes') ?>">
                    <i class="bi bi-percent"></i> Comissoes
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (can('fidelidade.ver')): ?>
            <div class="sidebar-label">Relacionamento</div>
            <a class="sidebar-link <?= $isActive(['/admin/fidelidade']) && !$isActive(['/admin/fidelidade/cupons']) ? 'active' : '' ?>" href="<?= url('admin/fidelidade') ?>">
                <i class="bi bi-gift"></i> Fidelidade
            </a>
            <a class="sidebar-link <?= $isActive(['/admin/fidelidade/cupons']) ? 'active' : '' ?>" href="<?= url('admin/fidelidade/cupons') ?>">
                <i class="bi bi-ticket-perforated"></i> Cupons
            </a>
        <?php endif; ?>

        <?php if (can('relatorios.ver') || can('usuarios.ver') || can('configuracoes.ver') || can('logs.ver') || can('site.gerenciar')): ?>
            <div class="sidebar-label">Gestao</div>
            <?php if (can('relatorios.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/relatorios']) ? 'active' : '' ?>" href="<?= url('admin/relatorios') ?>">
                    <i class="bi bi-bar-chart-line"></i> Relatorios
                </a>
            <?php endif; ?>
            <?php if (can('usuarios.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/usuarios']) && !$isActive(['/admin/usuarios/perfis']) ? 'active' : '' ?>" href="<?= url('admin/usuarios') ?>">
                    <i class="bi bi-person-gear"></i> Usuarios
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/usuarios/perfis']) ? 'active' : '' ?>" href="<?= url('admin/usuarios/perfis') ?>">
                    <i class="bi bi-shield-lock"></i> Perfis e Permissoes
                </a>
            <?php endif; ?>
            <?php if (can('site.gerenciar')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/site']) && !$isActive(['/admin/site/carrossel']) && !$isActive(['/admin/site/galeria']) && !$isActive(['/admin/site/fundos']) ? 'active' : '' ?>" href="<?= url('admin/site') ?>">
                    <i class="bi bi-window-desktop"></i> Conteudo do Site
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/site/carrossel']) ? 'active' : '' ?>" href="<?= url('admin/site/carrossel') ?>">
                    <i class="bi bi-images"></i> Carrossel
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/site/fundos']) ? 'active' : '' ?>" href="<?= url('admin/site/fundos') ?>">
                    <i class="bi bi-easel"></i> Imagens de Fundo
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/site/galeria']) ? 'active' : '' ?>" href="<?= url('admin/site/galeria') ?>">
                    <i class="bi bi-image"></i> Galeria
                </a>
            <?php endif; ?>
            <?php if (can('configuracoes.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes']) && !$isActive(['/admin/configuracoes/identidade']) && !$isActive(['/admin/configuracoes/whatsapp']) && !$isActive(['/admin/configuracoes/notificacoes']) && !$isActive(['/admin/configuracoes/logs']) && !$isActive(['/admin/configuracoes/horarios']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes') ?>">
                    <i class="bi bi-gear"></i> Configuracoes
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes/identidade']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes/identidade') ?>">
                    <i class="bi bi-palette"></i> Identidade Visual
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes/horarios']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes/horarios') ?>">
                    <i class="bi bi-clock"></i> Horarios
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes/whatsapp']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes/whatsapp') ?>">
                    <i class="bi bi-whatsapp"></i> WhatsApp
                </a>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes/notificacoes']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes/notificacoes') ?>">
                    <i class="bi bi-send-check"></i> Notificacoes
                </a>
            <?php endif; ?>
            <?php if (can('logs.ver')): ?>
                <a class="sidebar-link <?= $isActive(['/admin/configuracoes/logs']) ? 'active' : '' ?>" href="<?= url('admin/configuracoes/logs') ?>">
                    <i class="bi bi-journal-text"></i> Logs do Sistema
                </a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="sidebar-user">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr((string) ($u['nome'] ?? 'U'), 0, 1))) ?></span>
        <div class="flex-grow-1">
            <div class="text-white fw-semibold" style="font-size:.82rem"><?= e($u['nome'] ?? '') ?></div>
            <div style="font-size:.72rem;color:#9c8db8"><?= e($u['perfil_nome'] ?? '') ?></div>
        </div>
        <a href="<?= url('admin/configuracoes#tab-seguranca') ?>" class="text-white-50" data-bs-toggle="tooltip" title="Minha conta">
            <i class="bi bi-gear"></i>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop"></div>
