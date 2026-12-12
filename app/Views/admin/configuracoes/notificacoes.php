<?php
$statusInfo = [
    'enviado' => ['Enviado', 'success'],
    'erro' => ['Erro', 'danger'],
    'nao_configurado' => ['Nao configurado', 'secondary'],
];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Notificacoes WhatsApp</h1>
        <div class="page-sub">Historico de mensagens disparadas pelo sistema.</div>
    </div>
    <a href="<?= url('admin/configuracoes/whatsapp') ?>" class="btn btn-outline-primary"><i class="bi bi-whatsapp me-1"></i> Configurar integracao</a>
</div>

<form class="filters-bar" method="get" action="<?= url('admin/configuracoes/notificacoes') ?>">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">Todos</option>
                <option value="enviado" <?= $filtroStatus === 'enviado' ? 'selected' : '' ?>>Enviados</option>
                <option value="erro" <?= $filtroStatus === 'erro' ? 'selected' : '' ?>>Com erro</option>
                <option value="nao_configurado" <?= $filtroStatus === 'nao_configurado' ? 'selected' : '' ?>>Nao configurados</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="card-soft">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle" data-table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Tipo</th>
                        <th>Agendamento</th>
                        <th>Destinatario</th>
                        <th class="text-center">Tentativas</th>
                        <th>Status</th>
                        <th>Resposta / Mensagem</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($notificacoes as $n): ?>
                    <?php $info = $statusInfo[$n['status']] ?? [ucfirst($n['status']), 'secondary']; ?>
                    <tr>
                        <td><?= (int) $n['id'] ?></td>
                        <td><?= datetime_br($n['created_at']) ?></td>
                        <td><?= e($n['tipo']) ?></td>
                        <td>
                            <?php if (!empty($n['agendamento_id'])): ?>
                                <a href="<?= url('admin/agendamentos/' . $n['agendamento_id']) ?>" class="text-decoration-none"><?= e($n['agendamento_codigo'] ?: '#' . $n['agendamento_id']) ?></a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= e($n['destinatario'] ?: '—') ?></td>
                        <td class="text-center"><?= (int) $n['tentativas'] ?></td>
                        <td><span class="badge bg-<?= e($info[1]) ?>"><?= e($info[0]) ?></span></td>
                        <td class="text-muted-2" style="max-width:340px;font-size:.8rem">
                            <?php $resumo = $n['status'] === 'erro' ? $n['resposta'] : $n['mensagem']; ?>
                            <span title="<?= e((string) $n['resposta']) ?>"><?= e(mb_strimwidth((string) $resumo, 0, 120, '...')) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$notificacoes): ?><div class="text-muted-2 py-3 text-center">Nenhuma notificacao registrada.</div><?php endif; ?>
    </div>
</div>
