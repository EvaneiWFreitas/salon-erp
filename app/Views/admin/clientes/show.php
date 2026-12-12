<?php
$totalPendente = 0.0;
foreach ($pendentes as $p) {
    $totalPendente += (float) $p['valor'];
}
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/clientes') ?>">Clientes</a> / Ficha</div>
        <h1><?= e($cliente['nome']) ?></h1>
        <div class="page-sub"><?= e($cliente['codigo']) ?> &middot; Cliente desde <?= date_br($cliente['created_at']) ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (!empty($cliente['whatsapp'])): ?>
            <a href="<?= e(whatsapp_link($cliente['whatsapp'], 'Ola ' . $cliente['nome'] . '!')) ?>" target="_blank" rel="noopener" class="btn btn-outline-primary"><i class="bi bi-whatsapp me-1"></i> WhatsApp</a>
        <?php endif; ?>
        <?php if (can('clientes.gerenciar')): ?>
            <a href="<?= url('admin/clientes/' . $cliente['id'] . '/editar') ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Editar</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="card-soft h-100">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-4">
                    <div class="d-flex align-items-center gap-3">
                        <span class="avatar-initials" style="width:62px;height:62px;font-size:1.4rem"><?= e(mb_strtoupper(mb_substr($cliente['nome'], 0, 1))) ?></span>
                        <div>
                            <div class="fw-bold" style="font-size:1.05rem"><?= e($cliente['nome']) ?></div>
                            <div class="text-muted-2" style="font-size:.82rem"><?= e($cliente['email'] ?: 'Sem e-mail cadastrado') ?></div>
                            <div class="mt-2 d-flex gap-1">
                                <?= (int) $cliente['ativo'] === 1 ? '<span class="badge badge-soft-success">Ativo</span>' : '<span class="badge badge-soft-secondary">Inativo</span>' ?>
                                <?= !empty($cliente['vip']) ? '<span class="badge badge-soft-warning">VIP</span>' : '' ?>
                                <?= (int) $cliente['consentimento_lgpd'] === 1 ? '<span class="badge badge-soft-info">LGPD ok</span>' : '<span class="badge badge-soft-danger">Sem consentimento</span>' ?>
                            </div>
                        </div>
                    </div>
                    <div class="flex-grow-1" style="min-width:260px">
                        <dl class="row detail-list mb-0">
                            <dt class="col-5">Telefone</dt><dd class="col-7"><?= e($cliente['telefone'] ?: '—') ?></dd>
                            <dt class="col-5">WhatsApp</dt><dd class="col-7"><?= e($cliente['whatsapp'] ?: '—') ?></dd>
                            <dt class="col-5">Nascimento</dt><dd class="col-7"><?= $cliente['data_nascimento'] ? date_br($cliente['data_nascimento']) : '—' ?></dd>
                            <dt class="col-5">CPF</dt><dd class="col-7"><?= e($cliente['cpf'] ?: '—') ?></dd>
                            <dt class="col-5">Endereco</dt><dd class="col-7 mb-0"><?= e(trim(($cliente['endereco'] ?? '') . ($cliente['numero'] ? ', ' . $cliente['numero'] : '') . ($cliente['bairro'] ? ' - ' . $cliente['bairro'] : '') . ($cliente['cidade'] ? ', ' . $cliente['cidade'] : '')) ?: '—') ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="row g-3">
            <div class="col-6"><div class="summary-tile h-100"><span class="lbl">Total gasto</span><span class="val text-success"><?= money($totalGasto) ?></span></div></div>
            <div class="col-6"><div class="summary-tile h-100"><span class="lbl">Pontos</span><span class="val text-primary"><?= (int) $cliente['pontos_fidelidade'] ?></span></div></div>
            <div class="col-6"><div class="summary-tile h-100"><span class="lbl">Agendamentos</span><span class="val"><?= count($agendamentos) ?></span></div></div>
            <div class="col-6"><div class="summary-tile h-100"><span class="lbl">A receber</span><span class="val <?= $totalPendente > 0 ? 'text-danger' : '' ?>"><?= money($totalPendente) ?></span></div></div>
        </div>
    </div>
</div>

<ul class="nav nav-tabs nav-tabs-soft mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabAgendamentos" type="button">Agendamentos <span class="badge badge-soft-primary ms-1"><?= count($agendamentos) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAtendimentos" type="button">Atendimentos <span class="badge badge-soft-primary ms-1"><?= count($atendimentos) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabFinanceiro" type="button">Financeiro <span class="badge badge-soft-danger ms-1"><?= count($pendentes) ?></span></button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabFidelidade" type="button">Fidelidade</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="tabAgendamentos">
        <div class="card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Data</th><th>Hora</th><th>Servico</th><th>Profissional</th><th>Valor</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($agendamentos as $a): ?>
                        <tr>
                            <td><?= date_br($a['data']) ?></td>
                            <td><?= hora_br($a['hora_inicio']) ?></td>
                            <td><?= e($a['servico_nome']) ?></td>
                            <td class="text-muted-2"><?= e($a['profissional_nome']) ?></td>
                            <td><?= money($a['valor']) ?></td>
                            <td><?= status_badge($a['status']) ?></td>
                            <td class="text-end"><a href="<?= url('admin/agendamentos/' . $a['id']) ?>" class="btn btn-sm btn-outline-primary btn-icon"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$agendamentos): ?><tr><td colspan="7" class="text-center text-muted-2 py-4">Nenhum agendamento registrado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabAtendimentos">
        <div class="card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Data</th><th>Profissional</th><th>Servicos</th><th>Produtos</th><th>Desconto</th><th>Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($atendimentos as $at): ?>
                        <tr>
                            <td><?= datetime_br($at['data']) ?></td>
                            <td><?= e($at['profissional_nome']) ?></td>
                            <td><?= money($at['valor_servicos']) ?></td>
                            <td><?= money($at['valor_produtos']) ?></td>
                            <td><?= money($at['desconto']) ?></td>
                            <td class="fw-semibold"><?= money($at['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$atendimentos): ?><tr><td colspan="6" class="text-center text-muted-2 py-4">Nenhum atendimento concluido.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabFinanceiro">
        <div class="card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Descricao</th><th>Vencimento</th><th>Valor</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($pendentes as $p): ?>
                        <tr>
                            <td><?= e($p['descricao']) ?></td>
                            <td><?= date_br($p['vencimento']) ?></td>
                            <td class="fw-semibold"><?= money($p['valor']) ?></td>
                            <td><span class="badge badge-soft-warning">Pendente</span></td>
                            <td class="text-end">
                                <?php if (can('financeiro.gerenciar')): ?>
                                    <form method="post" action="<?= url('admin/financeiro/receber/' . $p['id'] . '/pagar') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Receber</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$pendentes): ?><tr><td colspan="5" class="text-center text-muted-2 py-4">Nenhuma pendencia financeira.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="tabFidelidade">
        <div class="card-soft">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Data</th><th>Tipo</th><th>Descricao</th><th class="text-end">Pontos</th></tr></thead>
                    <tbody>
                    <?php foreach ($fidelidade as $f): ?>
                        <tr>
                            <td><?= datetime_br($f['data']) ?></td>
                            <td>
                                <?php
                                $tipoClass = ['credito' => 'success', 'debito' => 'danger', 'resgate' => 'primary'][$f['tipo']] ?? 'secondary';
                                ?>
                                <span class="badge badge-soft-<?= $tipoClass ?>"><?= e(ucfirst($f['tipo'])) ?></span>
                            </td>
                            <td class="text-muted-2"><?= e($f['descricao'] ?: '—') ?></td>
                            <td class="text-end fw-semibold <?= (int) $f['pontos'] < 0 ? 'text-danger' : 'text-success' ?>"><?= (int) $f['pontos'] > 0 ? '+' : '' ?><?= (int) $f['pontos'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$fidelidade): ?><tr><td colspan="4" class="text-center text-muted-2 py-4">Nenhuma movimentacao de pontos.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (can('clientes.gerenciar')): ?>
    <div class="card-soft mt-3">
        <div class="card-header"><i class="bi bi-shield-exclamation me-2"></i>Acoes sensiveis</div>
        <div class="card-body d-flex flex-wrap gap-2">
            <?php if ((int) $cliente['ativo'] === 1): ?>
                <form method="post" action="<?= url('admin/clientes/' . $cliente['id'] . '/excluir') ?>" data-confirm="Desativar este cliente? O historico sera preservado.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-person-dash me-1"></i> Desativar cliente</button>
                </form>
            <?php endif; ?>
            <form method="post" action="<?= url('admin/clientes/' . $cliente['id'] . '/anonimizar') ?>" data-confirm="Anonimizar todos os dados pessoais deste cliente conforme a LGPD? Esta acao nao pode ser desfeita.">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-eye-slash me-1"></i> Anonimizar (LGPD)</button>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($cliente['observacoes']) || !empty($cliente['preferencias'])): ?>
    <div class="row g-3 mt-1">
        <?php if (!empty($cliente['preferencias'])): ?>
            <div class="col-md-6"><div class="card-soft h-100"><div class="card-header">Preferencias</div><div class="card-body text-muted-2"><?= nl2br(e($cliente['preferencias'])) ?></div></div></div>
        <?php endif; ?>
        <?php if (!empty($cliente['observacoes'])): ?>
            <div class="col-md-6"><div class="card-soft h-100"><div class="card-header">Observacoes internas</div><div class="card-body text-muted-2"><?= nl2br(e($cliente['observacoes'])) ?></div></div></div>
        <?php endif; ?>
    </div>
<?php endif; ?>
