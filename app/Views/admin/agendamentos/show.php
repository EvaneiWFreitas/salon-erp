<?php
$statusMap = agendamento_status_map();
$statusInfo = $statusMap[$agendamento['status']] ?? ['label' => $agendamento['status'], 'cor' => 'secondary'];
$whatsapp = (string) ($agendamento['cliente_whatsapp'] ?: $agendamento['cliente_telefone']);
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/agendamentos') ?>">Agenda</a> / <?= e($agendamento['codigo']) ?></div>
        <h1 class="d-flex align-items-center gap-2">Agendamento <span class="badge badge-soft-<?= e($statusInfo['cor']) ?> fs-6"><?= e($statusInfo['label']) ?></span></h1>
        <div class="page-sub"><?= date_br($agendamento['data']) ?> &middot; <?= hora_br($agendamento['hora_inicio']) ?> as <?= hora_br($agendamento['hora_fim']) ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($whatsapp !== ''): ?>
            <a href="<?= e(whatsapp_link($whatsapp, 'Ola ' . $agendamento['cliente_nome'] . '! Sobre seu agendamento ' . $agendamento['codigo'] . '...')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>
        <?php endif; ?>
        <?php if (can('agendamentos.gerenciar')): ?>
            <?php if (in_array($agendamento['status'], ['pendente', 'confirmado'], true)): ?>
                <a href="<?= url('admin/agendamentos/' . $agendamento['id'] . '/concluir') ?>" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Concluir atendimento</a>
                <a href="<?= url('admin/agendamentos/' . $agendamento['id'] . '/editar') ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Editar</a>
            <?php endif; ?>
            <form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/lembrete') ?>" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-bell me-1"></i> Enviar lembrete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card-soft mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Detalhes</div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-md-6">
                        <dl class="row detail-list mb-0">
                            <dt class="col-5">Codigo</dt><dd class="col-7"><?= e($agendamento['codigo']) ?></dd>
                            <dt class="col-5">Cliente</dt><dd class="col-7"><a href="<?= url('admin/clientes/' . $agendamento['cliente_id']) ?>" class="text-decoration-none"><?= e($agendamento['cliente_nome']) ?></a></dd>
                            <dt class="col-5">Telefone</dt><dd class="col-7"><?= e($agendamento['cliente_telefone'] ?: '—') ?></dd>
                            <dt class="col-5">E-mail</dt><dd class="col-7"><?= e($agendamento['cliente_email'] ?: '—') ?></dd>
                        </dl>
                    </div>
                    <div class="col-md-6">
                        <dl class="row detail-list mb-0">
                            <dt class="col-5">Servico</dt><dd class="col-7"><?= e($agendamento['servico_nome']) ?></dd>
                            <dt class="col-5">Profissional</dt><dd class="col-7"><?= e($agendamento['profissional_nome']) ?></dd>
                            <dt class="col-5">Valor</dt><dd class="col-7"><?= money($agendamento['valor']) ?></dd>
                            <dt class="col-5">Origem</dt><dd class="col-7"><?= $agendamento['origem'] === 'online' ? 'Site' : 'Painel' ?></dd>
                        </dl>
                    </div>
                    <?php if (!empty($agendamento['observacoes'])): ?>
                        <div class="col-12">
                            <div class="text-muted-2" style="font-size:.75rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700">Observacoes</div>
                            <div><?= nl2br(e($agendamento['observacoes'])) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($agendamento['motivo_cancelamento'])): ?>
                        <div class="col-12">
                            <div class="alert alert-danger mb-0"><strong>Motivo do cancelamento:</strong> <?= e($agendamento['motivo_cancelamento']) ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($atendimento): ?>
            <div class="card-soft mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt me-2"></i>Atendimento realizado</span>
                    <span class="badge badge-soft-success">Concluido</span>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3"><div class="summary-tile"><span class="lbl">Servicos</span><span class="val"><?= money($atendimento['valor_servicos']) ?></span></div></div>
                        <div class="col-md-3"><div class="summary-tile"><span class="lbl">Desconto</span><span class="val"><?= money($atendimento['desconto']) ?></span></div></div>
                        <div class="col-md-3"><div class="summary-tile"><span class="lbl">Total</span><span class="val text-primary"><?= money($atendimento['total']) ?></span></div></div>
                        <div class="col-md-3"><div class="summary-tile"><span class="lbl">Data</span><span class="val" style="font-size:1rem"><?= datetime_br($atendimento['data']) ?></span></div></div>
                    </div>
                    <?php if ($produtos): ?>
                        <div class="table-responsive mt-3">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Produto utilizado</th><th class="text-center">Qtd</th></tr></thead>
                                <tbody>
                                <?php foreach ($produtos as $p): ?>
                                    <tr><td><?= e($p['nome']) ?></td><td class="text-center"><?= (int) $p['quantidade'] ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="card-soft">
            <div class="card-header"><i class="bi bi-clock-history me-2"></i>Historico</div>
            <div class="card-body">
                <div class="timeline">
                    <?php foreach ($historico as $h): ?>
                        <div class="timeline-item">
                            <div class="tl-title"><?= e(ucfirst(str_replace('_', ' ', $h['acao']))) ?></div>
                            <div class="text-muted-2" style="font-size:.85rem"><?= e($h['detalhes'] ?: '') ?></div>
                            <div class="tl-meta"><?= datetime_br($h['created_at']) ?><?= !empty($h['usuario_nome']) ? ' · ' . e($h['usuario_nome']) : ' · Site' ?></div>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$historico): ?><div class="text-muted-2">Sem eventos registrados.</div><?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-soft mb-3">
            <div class="card-header"><i class="bi bi-toggle-on me-2"></i>Acoes de status</div>
            <div class="card-body d-grid gap-2">
                <?php if (can('agendamentos.gerenciar')): ?>
                    <?php if ($agendamento['status'] === 'pendente'): ?>
                        <form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/status') ?>">
                            <?= csrf_field() ?><input type="hidden" name="acao" value="confirmar">
                            <button type="submit" class="btn btn-success w-100"><i class="bi bi-check2 me-1"></i> Confirmar agendamento</button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($agendamento['status'], ['pendente', 'confirmado'], true)): ?>
                        <form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/status') ?>" data-confirm="Marcar como falta?">
                            <?= csrf_field() ?><input type="hidden" name="acao" value="faltou">
                            <button type="submit" class="btn btn-outline-secondary w-100"><i class="bi bi-person-x me-1"></i> Registrar falta</button>
                        </form>
                        <button class="btn btn-outline-danger w-100" type="button" data-bs-toggle="collapse" data-bs-target="#boxCancelar"><i class="bi bi-x-circle me-1"></i> Cancelar agendamento</button>
                        <div class="collapse" id="boxCancelar">
                            <form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/status') ?>" class="mt-2" data-confirm="Confirmar cancelamento?">
                                <?= csrf_field() ?><input type="hidden" name="acao" value="cancelar">
                                <input type="text" class="form-control mb-2" name="motivo" placeholder="Motivo do cancelamento" maxlength="255">
                                <button type="submit" class="btn btn-danger w-100">Confirmar cancelamento</button>
                            </form>
                        </div>
                    <?php endif; ?>
                    <?php if (in_array($agendamento['status'], ['cancelado', 'faltou'], true)): ?>
                        <form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/status') ?>">
                            <?= csrf_field() ?><input type="hidden" name="acao" value="reabrir">
                            <button type="submit" class="btn btn-outline-primary w-100"><i class="bi bi-arrow-counterclockwise me-1"></i> Reabrir (pendente)</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($agendamento['status'] === 'concluido'): ?>
                        <div class="text-muted-2 text-center">Atendimento finalizado. Nenhuma acao disponivel.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="text-muted-2">Voce nao tem permissao para alterar o status.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-soft">
            <div class="card-header"><i class="bi bi-lightning me-2"></i>Atalhos</div>
            <div class="card-body d-grid gap-2">
                <a href="<?= url('admin/agendamentos/novo?data=' . urlencode($agendamento['data'])) ?>" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Novo agendamento nesta data</a>
                <a href="<?= url('admin/clientes/' . $agendamento['cliente_id']) ?>" class="btn btn-outline-primary"><i class="bi bi-person me-1"></i> Ver ficha da cliente</a>
                <a href="<?= url('admin/agendamentos') ?>" class="btn btn-outline-primary"><i class="bi bi-calendar3 me-1"></i> Voltar para agenda</a>
            </div>
        </div>
    </div>
</div>
