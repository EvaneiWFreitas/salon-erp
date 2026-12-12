<?php
$v = function (string $chave, $padrao = '') use ($cfg) {
    return (string) ($cfg[$chave] ?? $padrao);
};
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Configuracoes</h1>
        <div class="page-sub">Dados do salao, agendamento online, fidelidade, seguranca e backup.</div>
    </div>
</div>

<ul class="nav nav-tabs nav-tabs-soft mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-geral" type="button">Geral</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-agendamento" type="button">Agendamento</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-fidelidade" type="button">Fidelidade</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-lgpd" type="button">LGPD</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-seguranca" type="button">Seguranca</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-backup" type="button">Backup</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tab-geral">
        <form method="post" action="<?= url('admin/configuracoes/salvar') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="_grupo" value="geral">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-soft mb-3">
                        <div class="card-header">Identidade do salao</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label">Nome do salao</label>
                                    <input type="text" class="form-control" name="salon_nome" value="<?= e($v('salon_nome')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CNPJ</label>
                                    <input type="text" class="form-control" name="salon_cnpj" value="<?= e($v('salon_cnpj')) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Slogan</label>
                                    <input type="text" class="form-control" name="salon_slogan" value="<?= e($v('salon_slogan')) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Logotipo</label>
                                    <input type="file" class="form-control" name="salon_logo" accept="image/*">
                                    <?php if ($v('salon_logo') !== ''): ?><div class="form-text">Logotipo atual configurado.</div><?php endif; ?>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Sobre o salao</label>
                                    <textarea class="form-control" name="salon_sobre" rows="3"><?= e($v('salon_sobre')) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-soft mb-3">
                        <div class="card-header">Contato e endereco</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Telefone</label>
                                    <input type="text" class="form-control" name="salon_telefone" value="<?= e($v('salon_telefone')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">WhatsApp</label>
                                    <input type="text" class="form-control" name="salon_whatsapp" value="<?= e($v('salon_whatsapp')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">E-mail</label>
                                    <input type="email" class="form-control" name="salon_email" value="<?= e($v('salon_email')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Instagram</label>
                                    <input type="text" class="form-control" name="salon_instagram" value="<?= e($v('salon_instagram')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Facebook</label>
                                    <input type="text" class="form-control" name="salon_facebook" value="<?= e($v('salon_facebook')) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">CEP</label>
                                    <input type="text" class="form-control" name="salon_cep" value="<?= e($v('salon_cep')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Endereco</label>
                                    <input type="text" class="form-control" name="salon_endereco" value="<?= e($v('salon_endereco')) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Numero</label>
                                    <input type="text" class="form-control" name="salon_numero" value="<?= e($v('salon_numero')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Bairro</label>
                                    <input type="text" class="form-control" name="salon_bairro" value="<?= e($v('salon_bairro')) ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Cidade</label>
                                    <input type="text" class="form-control" name="salon_cidade" value="<?= e($v('salon_cidade')) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">UF</label>
                                    <input type="text" class="form-control" name="salon_estado" value="<?= e($v('salon_estado')) ?>" maxlength="2">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-soft">
                        <div class="card-header">Home do site</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Titulo do hero</label>
                                    <input type="text" class="form-control" name="salon_hero_titulo" value="<?= e($v('salon_hero_titulo')) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Subtitulo do hero</label>
                                    <textarea class="form-control" name="salon_hero_subtitulo" rows="2"><?= e($v('salon_hero_subtitulo')) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Mapa (iframe ou embed)</label>
                                    <textarea class="form-control" name="salon_mapa" rows="3"><?= e($v('salon_mapa')) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card-soft mb-3">
                        <div class="card-header">Moeda</div>
                        <div class="card-body">
                            <select class="form-select" name="moeda">
                                <option value="BRL" <?= $v('moeda', 'BRL') === 'BRL' ? 'selected' : '' ?>>Real (BRL)</option>
                            </select>
                        </div>
                    </div>
                    <?php if (can('configuracoes.gerenciar')): ?>
                        <div class="card-soft">
                            <div class="card-body">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar configuracoes</button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tab-agendamento">
        <form method="post" action="<?= url('admin/configuracoes/salvar') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_grupo" value="agendamento">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-soft">
                        <div class="card-header">Regras de agendamento</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="agendamento_online_ativo" name="agendamento_online_ativo" value="1" <?= $v('agendamento_online_ativo') === '1' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="agendamento_online_ativo">Permitir agendamento online pelo site</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Intervalo entre horarios (min)</label>
                                    <input type="number" min="5" step="5" class="form-control" name="agendamento_intervalo" value="<?= e($v('agendamento_intervalo', '30')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Antecedencia minima (horas)</label>
                                    <input type="number" min="0" class="form-control" name="agendamento_antecedencia_minima_horas" value="<?= e($v('agendamento_antecedencia_minima_horas', '1')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Antecedencia maxima (dias)</label>
                                    <input type="number" min="1" class="form-control" name="agendamento_antecedencia_maxima_dias" value="<?= e($v('agendamento_antecedencia_maxima_dias', '60')) ?>">
                                </div>
                                <div class="col-12">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="agendamento_confirmacao_automatica" name="agendamento_confirmacao_automatica" value="1" <?= $v('agendamento_confirmacao_automatica') === '1' ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="agendamento_confirmacao_automatica">Confirmar agendamentos online automaticamente</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Cancelamento minimo (horas)</label>
                                    <input type="number" min="0" class="form-control" name="politica_cancelamento_horas" value="<?= e($v('politica_cancelamento_horas', '4')) ?>">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Texto da politica de cancelamento</label>
                                    <textarea class="form-control" name="politica_cancelamento_texto" rows="4"><?= e($v('politica_cancelamento_texto')) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if (can('configuracoes.gerenciar')): ?>
                    <div class="col-lg-4">
                        <div class="card-soft"><div class="card-body"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar</button></div></div>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tab-fidelidade">
        <form method="post" action="<?= url('admin/configuracoes/salvar') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_grupo" value="fidelidade">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-soft">
                        <div class="card-header">Programa de fidelidade</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Pontos por real gasto</label>
                                    <input type="number" step="0.1" min="0" class="form-control" name="fidelidade_pontos_por_real" value="<?= e($v('fidelidade_pontos_por_real', '1')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Pontos minimos para resgate</label>
                                    <input type="number" min="0" class="form-control" name="fidelidade_resgate_minimo" value="<?= e($v('fidelidade_resgate_minimo', '100')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Valor do cupom de resgate (R$)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" name="fidelidade_valor_resgate" value="<?= e($v('fidelidade_valor_resgate', '10')) ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php if (can('configuracoes.gerenciar')): ?>
                    <div class="col-lg-4">
                        <div class="card-soft"><div class="card-body"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar</button></div></div>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tab-lgpd">
        <form method="post" action="<?= url('admin/configuracoes/salvar') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_grupo" value="lgpd">
            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card-soft">
                        <div class="card-header">Politica de privacidade (LGPD)</div>
                        <div class="card-body">
                            <textarea class="form-control" name="lgpd_texto" rows="12"><?= e($v('lgpd_texto')) ?></textarea>
                        </div>
                    </div>
                </div>
                <?php if (can('configuracoes.gerenciar')): ?>
                    <div class="col-lg-4">
                        <div class="card-soft"><div class="card-body"><button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> Salvar</button></div></div>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="tab-seguranca">
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card-soft">
                    <div class="card-header"><i class="bi bi-key me-2"></i>Alterar minha senha</div>
                    <div class="card-body">
                        <form method="post" action="<?= url('admin/configuracoes/senha') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="senha_atual">Senha atual *</label>
                                <input type="password" class="form-control" id="senha_atual" name="senha_atual" required autocomplete="current-password">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="senha_nova">Nova senha *</label>
                                <input type="password" class="form-control" id="senha_nova" name="senha_nova" required minlength="6" autocomplete="new-password">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="senha_confirmacao">Confirmar nova senha *</label>
                                <input type="password" class="form-control" id="senha_confirmacao" name="senha_confirmacao" required minlength="6" autocomplete="new-password">
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-shield-lock me-1"></i> Alterar senha</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tab-backup">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-database me-2"></i>Backups do banco de dados</span>
                <?php if (can('configuracoes.gerenciar')): ?>
                    <form method="post" action="<?= url('admin/configuracoes/backup') ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i> Gerar backup agora</button>
                    </form>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Arquivo</th><th>Data</th><th class="text-end">Tamanho</th><th class="text-end">Acoes</th></tr></thead>
                        <tbody>
                        <?php foreach ($backups as $b): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($b['arquivo']) ?></td>
                                <td><?= datetime_br($b['data']) ?></td>
                                <td class="text-end"><?= number_br($b['tamanho'] / 1024, 1) ?> KB</td>
                                <td class="text-end">
                                    <a href="<?= url('admin/configuracoes/backup/download/' . rawurlencode($b['arquivo'])) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                                    <?php if (can('configuracoes.gerenciar')): ?>
                                        <form method="post" action="<?= url('admin/configuracoes/backup/' . rawurlencode($b['arquivo']) . '/excluir') ?>" class="d-inline" data-confirm="Excluir este backup?">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-icon btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (!$backups): ?><div class="text-muted-2 py-2 text-center">Nenhum backup gerado ainda.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (location.hash) {
        const trigger = document.querySelector('.nav-tabs [data-bs-target="' + location.hash + '"]');
        if (trigger) {
            new bootstrap.Tab(trigger).show();
        }
    }
});
</script>
