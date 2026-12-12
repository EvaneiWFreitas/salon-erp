<?php
$minimo = (int) setting('fidelidade_resgate_minimo', 100);
$valorResgate = (float) setting('fidelidade_valor_resgate', 10);
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Fidelidade e campanhas</h1>
        <div class="page-sub">Programa de pontos, aniversariantes e cupons.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/fidelidade/cupons') ?>" class="btn btn-outline-primary"><i class="bi bi-ticket-perforated me-1"></i> Cupons</a>
        <?php if (can('fidelidade.gerenciar')): ?>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPontos"><i class="bi bi-plus-lg me-1"></i> Ajustar pontos</button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-primary-soft"><i class="bi bi-stars"></i></div>
            <div>
                <div class="stat-value"><?= number_br($resumo['pontos_ativos'] ?? 0) ?></div>
                <div class="stat-label">Pontos ativos</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-warning-soft"><i class="bi bi-gem"></i></div>
            <div>
                <div class="stat-value"><?= (int) ($resumo['vips'] ?? 0) ?></div>
                <div class="stat-label">Clientes VIP</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon bg-success-soft"><i class="bi bi-ticket-perforated"></i></div>
            <div>
                <div class="stat-value"><?= (int) ($resumo['cupons_ativos'] ?? 0) ?></div>
                <div class="stat-label">Cupons ativos</div>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle me-1"></i>
    Resgate: <strong><?= $minimo ?> pontos</strong> = cupom de <strong><?= money($valorResgate) ?></strong> valido por 30 dias.
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card-soft">
            <div class="card-header">Ranking de pontos</div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle" data-table>
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>WhatsApp</th>
                                <th class="text-center">Pontos</th>
                                <th>Nivel</th>
                                <th class="text-end">Acoes</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($clientes as $c): ?>
                            <tr>
                                <td>
                                    <a href="<?= url('admin/clientes/' . $c['id']) ?>" class="text-decoration-none fw-semibold"><?= e($c['nome']) ?></a>
                                    <div class="text-muted-2" style="font-size:.72rem"><?= e($c['codigo']) ?></div>
                                </td>
                                <td><?= e($c['whatsapp'] ?: '—') ?></td>
                                <td class="text-center"><span class="badge badge-soft-primary"><?= (int) $c['pontos_fidelidade'] ?></span></td>
                                <td><?= $c['vip'] ? '<span class="badge bg-warning text-dark">VIP</span>' : '<span class="badge bg-secondary">Padrao</span>' ?></td>
                                <td class="text-end">
                                    <?php if (can('fidelidade.gerenciar')): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal" data-bs-target="#modalPontos"
                                                data-cliente-id="<?= (int) $c['id'] ?>"
                                                data-cliente-nome="<?= e($c['nome']) ?>"
                                                data-cliente-pontos="<?= (int) $c['pontos_fidelidade'] ?>">
                                            Pontos
                                        </button>
                                        <?php if ((int) $c['pontos_fidelidade'] >= $minimo): ?>
                                            <form method="post" action="<?= url('admin/fidelidade/resgatar') ?>" class="d-inline" data-confirm="Gerar cupom de <?= money($valorResgate) ?> para <?= e($c['nome']) ?>?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="cliente_id" value="<?= (int) $c['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-gift me-1"></i> Resgatar</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card-soft mb-3">
            <div class="card-header"><i class="bi bi-balloon me-2"></i>Aniversariantes do mes</div>
            <div class="card-body py-2">
                <?php foreach ($aniversariantes as $a): ?>
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <div>
                            <div class="fw-semibold" style="font-size:.88rem"><?= e($a['nome']) ?></div>
                            <div class="text-muted-2" style="font-size:.75rem"><?= date_br($a['data_nascimento']) ?></div>
                        </div>
                        <?php if (!empty($a['whatsapp'])): ?>
                            <a class="social-btn" href="<?= e(whatsapp_link($a['whatsapp'], 'Feliz aniversario, ' . $a['nome'] . '! A Studio Bella deseja um dia especial.')) ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$aniversariantes): ?><div class="text-muted-2 py-3 text-center">Nenhum aniversariante este mes.</div><?php endif; ?>
            </div>
        </div>

        <div class="card-soft">
            <div class="card-header">Ultimas movimentacoes</div>
            <div class="card-body py-2">
                <?php foreach ($movimentacoes as $m): ?>
                    <div class="py-2 border-bottom">
                        <div class="d-flex justify-content-between">
                            <span class="fw-semibold" style="font-size:.86rem"><?= e($m['cliente_nome']) ?></span>
                            <span class="fw-bold <?= (int) $m['pontos'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= (int) $m['pontos'] >= 0 ? '+' : '' ?><?= (int) $m['pontos'] ?></span>
                        </div>
                        <div class="text-muted-2" style="font-size:.75rem"><?= e($m['descricao']) ?> &middot; <?= datetime_br($m['data']) ?></div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$movimentacoes): ?><div class="text-muted-2 py-3 text-center">Sem movimentacoes.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (can('fidelidade.gerenciar')): ?>
<div class="modal fade" id="modalPontos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= url('admin/fidelidade/pontos') ?>" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title">Ajustar pontos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="pontosCliente">Cliente *</label>
                    <select class="form-select" id="pontosCliente" name="cliente_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" data-pontos="<?= (int) $c['pontos_fidelidade'] ?>"><?= e($c['nome']) ?> (<?= (int) $c['pontos_fidelidade'] ?> pts)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="pontosTipo">Operacao</label>
                        <select class="form-select" id="pontosTipo" name="tipo">
                            <option value="credito">Creditar</option>
                            <option value="debito">Debitar</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="pontosQtd">Pontos *</label>
                        <input type="number" min="1" class="form-control" id="pontosQtd" name="pontos" required>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="pontosDescricao">Descricao</label>
                    <input type="text" class="form-control" id="pontosDescricao" name="descricao" maxlength="180" placeholder="Ex.: Bonificacao de aniversario">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar pontos</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalPontos');
    if (!modal) return;
    modal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        if (btn && btn.hasAttribute('data-cliente-id')) {
            document.getElementById('pontosCliente').value = btn.getAttribute('data-cliente-id');
        }
    });
});
</script>
