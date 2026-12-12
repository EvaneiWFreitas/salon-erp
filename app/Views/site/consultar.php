<?php
$statusMap = [
    'pendente' => ['warning', 'Aguardando confirmacao'],
    'confirmado' => ['success', 'Confirmado'],
    'concluido' => ['primary', 'Concluido'],
    'cancelado' => ['danger', 'Cancelado'],
    'faltou' => ['secondary', 'Nao compareceu'],
];
$whatsapp = (string) setting('salon_whatsapp', '');
$statusAtual = (string) ($agendamento['status'] ?? '');
$statusClass = $statusMap[$statusAtual][0] ?? 'secondary';
$statusTexto = $statusMap[$statusAtual][1] ?? $statusAtual;
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Consultar agendamento</div>
        <h1>Consultar agendamento</h1>
        <p>Informe o codigo recebido na confirmacao para ver, alterar ou cancelar o seu horario.</p>
    </div>
</section>

<section class="section pt-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-soft mb-4"><div class="card-body">
                    <form method="get" action="<?= url('consultar') ?>" class="row g-2 align-items-end">
                        <div class="col-sm-8">
                            <label class="form-label" for="codigo">Codigo do agendamento</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="<?= e($codigo) ?>" placeholder="Ex.: AG260101AB12" required>
                        </div>
                        <div class="col-sm-4">
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Consultar</button>
                        </div>
                    </form>
                </div></div>

                <?php if ($codigo !== '' && !$agendamento): ?>
                    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Nao encontramos um agendamento com este codigo. Confira os caracteres e tente novamente.</div>
                <?php endif; ?>

                <?php if ($agendamento): ?>
                    <div class="card-soft mb-4"><div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <div class="text-muted-2" style="font-size:.8rem">Codigo</div>
                                <div class="h4 mb-0 text-primary" style="letter-spacing:.06em"><?= e($agendamento['codigo']) ?></div>
                            </div>
                            <span class="badge badge-soft-<?= $statusClass ?> px-3 py-2"><?= e($statusTexto) ?></span>
                        </div>
                        <dl class="row detail-list mb-0">
                            <dt class="col-sm-4">Servico</dt><dd class="col-sm-8"><?= e($agendamento['servico_nome']) ?> (<?= (int) $agendamento['duracao_minutos'] ?> min)</dd>
                            <dt class="col-sm-4">Profissional</dt><dd class="col-sm-8"><?= e($agendamento['profissional_nome']) ?></dd>
                            <dt class="col-sm-4">Data e hora</dt><dd class="col-sm-8"><?= date_br($agendamento['data']) ?> as <?= hora_br($agendamento['hora_inicio']) ?></dd>
                            <dt class="col-sm-4">Valor</dt><dd class="col-sm-8"><?= money($agendamento['valor']) ?></dd>
                            <dt class="col-sm-4">Cliente</dt><dd class="col-sm-8"><?= e($agendamento['cliente_nome']) ?></dd>
                            <?php if (!empty($agendamento['motivo_cancelamento'])): ?>
                                <dt class="col-sm-4">Motivo do cancelamento</dt><dd class="col-sm-8"><?= e($agendamento['motivo_cancelamento']) ?></dd>
                            <?php endif; ?>
                        </dl>
                    </div></div>

                    <?php if (in_array($agendamento['status'], ['pendente', 'confirmado'], true)): ?>
                        <div class="accordion mb-4" id="acoesAgendamento">
                            <div class="accordion-item border-0 card-soft mb-2 overflow-hidden">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#formAlterar">
                                        <i class="bi bi-clock-history me-2 text-primary"></i> Solicitar alteracao de horario
                                    </button>
                                </h2>
                                <div id="formAlterar" class="accordion-collapse collapse" data-bs-parent="#acoesAgendamento">
                                    <div class="accordion-body">
                                        <form method="post" action="<?= url('consultar/alterar') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="codigo" value="<?= e($agendamento['codigo']) ?>">
                                            <div class="mb-3">
                                                <label class="form-label" for="contato_alterar">Confirme seu telefone ou e-mail cadastrado</label>
                                                <input type="text" class="form-control" id="contato_alterar" name="contato" required placeholder="Telefone/WhatsApp ou e-mail">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="mensagem">Mensagem (opcional)</label>
                                                <textarea class="form-control" id="mensagem" name="mensagem" rows="2" placeholder="Descreva o novo horario desejado"></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-pill"><i class="bi bi-send me-1"></i> Enviar solicitacao</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <div class="accordion-item border-0 card-soft overflow-hidden">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#formCancelar">
                                        <i class="bi bi-x-circle me-2 text-danger"></i> Cancelar agendamento
                                    </button>
                                </h2>
                                <div id="formCancelar" class="accordion-collapse collapse" data-bs-parent="#acoesAgendamento">
                                    <div class="accordion-body">
                                        <form method="post" action="<?= url('consultar/cancelar') ?>" data-confirm="Deseja realmente cancelar este agendamento?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="codigo" value="<?= e($agendamento['codigo']) ?>">
                                            <div class="mb-3">
                                                <label class="form-label" for="contato_cancelar">Confirme seu telefone ou e-mail cadastrado</label>
                                                <input type="text" class="form-control" id="contato_cancelar" name="contato" required placeholder="Telefone/WhatsApp ou e-mail">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label" for="motivo">Motivo (opcional)</label>
                                                <input type="text" class="form-control" id="motivo" name="motivo" maxlength="255" placeholder="Por que deseja cancelar?">
                                            </div>
                                            <p class="text-muted-2" style="font-size:.82rem">Cancelamentos permitidos com ate <?= (int) setting('politica_cancelamento_horas', 24) ?> horas de antecedencia.</p>
                                            <button type="submit" class="btn btn-outline-danger btn-pill"><i class="bi bi-x-circle me-1"></i> Cancelar agendamento</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($whatsapp !== ''): ?>
                    <div class="text-center">
                        <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Preciso de ajuda com meu agendamento.')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-pill"><i class="bi bi-whatsapp me-1"></i> Precisa de ajuda? Fale conosco</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
