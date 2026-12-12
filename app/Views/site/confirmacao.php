<?php
$whatsapp = (string) setting('salon_whatsapp', '');
$statusMapConfirmacao = agendamento_status_map();
$statusClass = $statusMapConfirmacao[$agendamento['status']]['cor'] ?? 'secondary';
$statusTexto = $statusMapConfirmacao[$agendamento['status']]['label'] ?? $agendamento['status'];
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumb-mini mb-2"><a href="<?= url('/') ?>">Inicio</a> / Agendamento confirmado</div>
        <h1>Agendamento realizado!</h1>
        <p>Guarde o codigo abaixo para consultar, alterar ou cancelar o seu horario.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card-soft mb-4"><div class="card-body p-4 p-lg-5 text-center">
                    <div class="feature-icon mx-auto" style="width:72px;height:72px;font-size:2rem"><i class="bi bi-check2-circle"></i></div>
                    <h2 class="h4 mt-3 mb-1">Tudo certo, <?= e(explode(' ', (string) $agendamento['cliente_nome'])[0]) ?>!</h2>
                    <p class="text-muted-2">Seu horario foi reservado. Em breve voce recebera uma confirmacao no WhatsApp.</p>
                    <div class="d-inline-flex align-items-center gap-2 bg-soft rounded-pill px-4 py-2 my-3">
                        <span class="text-muted-2" style="font-size:.8rem">Codigo</span>
                        <strong class="text-primary" style="font-size:1.3rem;letter-spacing:.08em"><?= e($agendamento['codigo']) ?></strong>
                        <button type="button" class="btn btn-sm btn-outline-primary btn-icon" data-copy="<?= e($agendamento['codigo']) ?>" title="Copiar codigo"><i class="bi bi-clipboard"></i></button>
                    </div>
                    <div><span class="badge badge-soft-<?= $statusClass ?> px-3 py-2"><?= e($statusTexto) ?></span></div>
                </div></div>

                <div class="card-soft mb-4"><div class="card-body">
                    <h5 class="mb-3">Detalhes do agendamento</h5>
                    <dl class="row detail-list mb-0">
                        <dt class="col-sm-4">Servico</dt><dd class="col-sm-8"><?= e($agendamento['servico_nome']) ?> (<?= (int) $agendamento['duracao_minutos'] ?> min)</dd>
                        <dt class="col-sm-4">Profissional</dt><dd class="col-sm-8"><?= e($agendamento['profissional_nome']) ?></dd>
                        <dt class="col-sm-4">Data</dt><dd class="col-sm-8"><?= date_br($agendamento['data']) ?></dd>
                        <dt class="col-sm-4">Horario</dt><dd class="col-sm-8"><?= hora_br($agendamento['hora_inicio']) ?> as <?= hora_br($agendamento['hora_fim']) ?></dd>
                        <dt class="col-sm-4">Valor</dt><dd class="col-sm-8"><?= money($agendamento['valor']) ?></dd>
                        <dt class="col-sm-4">Cliente</dt><dd class="col-sm-8"><?= e($agendamento['cliente_nome']) ?></dd>
                        <?php if (!empty($agendamento['observacoes'])): ?>
                            <dt class="col-sm-4">Observacoes</dt><dd class="col-sm-8"><?= e($agendamento['observacoes']) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div></div>

                <div class="d-flex flex-wrap gap-2 justify-content-center">
                    <a href="<?= url('consultar?codigo=' . urlencode($agendamento['codigo'])) ?>" class="btn btn-primary btn-pill"><i class="bi bi-search me-1"></i> Consultar / alterar</a>
                    <?php if ($whatsapp !== ''): ?>
                        <a href="<?= e(whatsapp_link($whatsapp, 'Ola! Acabei de agendar o horario ' . $agendamento['codigo'] . '.')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary btn-pill"><i class="bi bi-whatsapp me-1"></i> Falar no WhatsApp</a>
                    <?php endif; ?>
                    <a href="<?= url('/') ?>" class="btn btn-outline-primary btn-pill">Voltar ao inicio</a>
                </div>
            </div>
        </div>
    </div>
</section>
