<?php
$saldoPrevisto = $caixaAberto ? (float) $caixaAberto['valor_abertura'] + (float) $totais['entradas'] - (float) $totais['saidas'] : 0.0;
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Caixa</h1>
        <div class="page-sub">Abertura, movimentacoes e fechamento do caixa.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/financeiro/fluxo') ?>" class="btn btn-outline-primary"><i class="bi bi-graph-up me-1"></i> Fluxo</a>
        <?php if ($caixaAberto && can('financeiro.gerenciar')): ?>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalFechar"><i class="bi bi-lock me-1"></i> Fechar caixa</button>
        <?php endif; ?>
    </div>
</div>

<?php if ($caixaAberto): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary-soft"><i class="bi bi-box-arrow-in-down"></i></div>
                <div>
                    <div class="stat-value"><?= money($caixaAberto['valor_abertura']) ?></div>
                    <div class="stat-label">Abertura &middot; <?= datetime_br($caixaAberto['data_abertura']) ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-success-soft"><i class="bi bi-arrow-down-circle"></i></div>
                <div>
                    <div class="stat-value text-success"><?= money($totais['entradas']) ?></div>
                    <div class="stat-label">Entradas</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-danger-soft"><i class="bi bi-arrow-up-circle"></i></div>
                <div>
                    <div class="stat-value text-danger"><?= money($totais['saidas']) ?></div>
                    <div class="stat-label">Saidas</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning-soft"><i class="bi bi-cash-stack"></i></div>
                <div>
                    <div class="stat-value"><?= money($saldoPrevisto) ?></div>
                    <div class="stat-label">Saldo previsto</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card-soft mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-ul me-2"></i>Movimentacoes do caixa</span>
            <span class="badge badge-soft-success">Aberto</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle" data-table>
                    <thead><tr><th>Hora</th><th>Tipo</th><th>Descricao</th><th>Forma</th><th>Usuario</th><th class="text-end">Valor</th></tr></thead>
                    <tbody>
                    <?php foreach ($movimentos as $m): ?>
                        <tr>
                            <td><?= datetime_br($m['created_at']) ?></td>
                            <td><span class="badge <?= $m['tipo'] === 'entrada' ? 'bg-success' : 'bg-danger' ?>"><?= $m['tipo'] === 'entrada' ? 'Entrada' : 'Saida' ?></span></td>
                            <td><?= e($m['descricao']) ?></td>
                            <td><?= e($m['forma_pagamento'] ?: '—') ?></td>
                            <td><?= e($m['usuario_nome'] ?: 'Sistema') ?></td>
                            <td class="text-end fw-semibold <?= $m['tipo'] === 'entrada' ? 'text-success' : 'text-danger' ?>">
                                <?= $m['tipo'] === 'entrada' ? '+' : '-' ?> <?= money($m['valor']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!$movimentos): ?><div class="text-muted-2 py-3 text-center">Nenhuma movimentacao registrada.</div><?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 mb-3">
        <div class="col-lg-5">
            <div class="card-soft">
                <div class="card-header"><i class="bi bi-unlock me-2"></i>Abrir caixa</div>
                <div class="card-body">
                    <div class="alert alert-info mb-3"><i class="bi bi-info-circle me-1"></i> Nao ha caixa aberto. Abra o caixa para registrar recebimentos, vendas e despesas do dia.</div>
                    <?php if (can('financeiro.gerenciar')): ?>
                        <form method="post" action="<?= url('admin/financeiro/caixa/abrir') ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label" for="valor_abertura">Valor de abertura (R$)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="valor_abertura" name="valor_abertura" value="0.00">
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="observacoes">Observacoes</label>
                                <textarea class="form-control" id="observacoes" name="observacoes" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-unlock me-1"></i> Abrir caixa</button>
                        </form>
                    <?php else: ?>
                        <div class="text-muted-2">Voce nao tem permissao para abrir o caixa.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="card-soft">
    <div class="card-header"><i class="bi bi-clock-history me-2"></i>Historico de fechamentos</div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Abertura</th>
                        <th>Fechamento</th>
                        <th class="text-end">Abertura (R$)</th>
                        <th class="text-end">Saldo sistema</th>
                        <th class="text-end">Informado</th>
                        <th class="text-end">Diferenca</th>
                        <th class="text-end">Acoes</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $h): ?>
                    <?php $dif = (float) $h['valor_fechamento'] - (float) $h['saldo_sistema']; ?>
                    <tr>
                        <td><?= (int) $h['id'] ?></td>
                        <td><?= datetime_br($h['data_abertura']) ?></td>
                        <td><?= datetime_br($h['data_fechamento']) ?></td>
                        <td class="text-end"><?= money($h['valor_abertura']) ?></td>
                        <td class="text-end"><?= money($h['saldo_sistema']) ?></td>
                        <td class="text-end"><?= money($h['valor_fechamento']) ?></td>
                        <td class="text-end <?= $dif < 0 ? 'text-danger' : ($dif > 0 ? 'text-success' : '') ?>"><?= money($dif) ?></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-icon btn-outline-primary" title="Visualizar"
                                    data-bs-toggle="modal" data-bs-target="#modalVerCaixa" data-caixa-id="<?= (int) $h['id'] ?>">
                                <i class="bi bi-eye"></i>
                            </button>
                            <?php if (can('financeiro.gerenciar')): ?>
                                <form method="post" action="<?= url('admin/financeiro/caixa/' . $h['id'] . '/excluir') ?>" class="d-inline" data-confirm="Excluir o registro do caixa #<?= (int) $h['id'] ?>? As movimentacoes vinculadas a ele tambem serao removidas.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Excluir"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (!$historico): ?><div class="text-muted-2 py-2 text-center">Nenhum caixa fechado ainda.</div><?php endif; ?>
    </div>
</div>

<?php if ($caixaAberto): ?>
    <div class="modal fade" id="modalFechar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="<?= url('admin/financeiro/caixa/fechar') ?>" class="modal-content">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Fechar caixa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted-2">Saldo previsto pelo sistema: <strong><?= money($saldoPrevisto) ?></strong></p>
                    <div class="mb-3">
                        <label class="form-label" for="valor_fechamento">Valor contado em caixa (R$)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="valor_fechamento" name="valor_fechamento" value="<?= e(number_format($saldoPrevisto, 2, '.', '')) ?>">
                    </div>
                    <div>
                        <label class="form-label" for="observacoes_fech">Observacoes</label>
                        <textarea class="form-control" id="observacoes_fech" name="observacoes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-lock me-1"></i> Fechar caixa</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="modalVerCaixa" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Caixa <span id="verCaixaId"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="verCaixaErro"></div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6 col-lg-3"><div class="summary-tile"><span class="lbl">Abertura</span><span class="val" id="verCaixaAbertura">—</span></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="summary-tile"><span class="lbl">Entradas</span><span class="val text-success" id="verCaixaEntradas">—</span></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="summary-tile"><span class="lbl">Saidas</span><span class="val text-danger" id="verCaixaSaidas">—</span></div></div>
                    <div class="col-sm-6 col-lg-3"><div class="summary-tile"><span class="lbl">Informado</span><span class="val" id="verCaixaInformado">—</span></div></div>
                </div>
                <dl class="row detail-list">
                    <dt class="col-sm-4">Usuario</dt><dd class="col-sm-8" id="verCaixaUsuario">—</dd>
                    <dt class="col-sm-4">Abertura</dt><dd class="col-sm-8" id="verCaixaDataAbertura">—</dd>
                    <dt class="col-sm-4">Fechamento</dt><dd class="col-sm-8" id="verCaixaFechamento">—</dd>
                    <dt class="col-sm-4">Saldo do sistema</dt><dd class="col-sm-8" id="verCaixaSaldoSistema">—</dd>
                    <dt class="col-sm-4">Diferenca</dt><dd class="col-sm-8" id="verCaixaDiferenca">—</dd>
                    <dt class="col-sm-4">Observacoes</dt><dd class="col-sm-8 mb-0" id="verCaixaObservacoes">—</dd>
                </dl>
                <h6 class="mt-4 mb-2"><i class="bi bi-list-ul me-1"></i>Movimentacoes do caixa</h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Data</th><th>Tipo</th><th>Descricao</th><th>Forma</th><th>Usuario</th><th class="text-end">Valor</th></tr></thead>
                        <tbody id="verCaixaMovimentos"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalCaixa = document.getElementById('modalVerCaixa');
    if (!modalCaixa) return;

    const caixaBase = <?= json_encode(url('admin/financeiro/caixa')) ?>;
    const setText = function (id, valor) {
        document.getElementById(id).textContent = valor;
    };

    modalCaixa.addEventListener('show.bs.modal', async function (event) {
        const id = event.relatedTarget.getAttribute('data-caixa-id');
        setText('verCaixaId', '#' + id);
        document.getElementById('verCaixaErro').classList.add('d-none');
        document.getElementById('verCaixaMovimentos').innerHTML = '';

        const res = await Salon.request(caixaBase + '/' + id + '/detalhes');
        if (!res.ok || !res.data.ok) {
            const erro = document.getElementById('verCaixaErro');
            erro.textContent = (res.data && res.data.message) || 'Nao foi possivel carregar os detalhes.';
            erro.classList.remove('d-none');
            return;
        }

        const c = res.data.caixa;
        setText('verCaixaAbertura', c.valor_abertura);
        setText('verCaixaEntradas', res.data.totais.entradas);
        setText('verCaixaSaidas', res.data.totais.saidas);
        setText('verCaixaInformado', c.valor_fechamento);
        setText('verCaixaUsuario', c.usuario);
        setText('verCaixaDataAbertura', c.abertura);
        setText('verCaixaFechamento', c.fechamento);
        setText('verCaixaSaldoSistema', c.saldo_sistema);
        setText('verCaixaDiferenca', c.diferenca);
        setText('verCaixaObservacoes', c.observacoes);

        const tbody = document.getElementById('verCaixaMovimentos');
        if (res.data.movimentos.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center text-muted-2 py-3';
            td.textContent = 'Nenhuma movimentacao registrada neste caixa.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        res.data.movimentos.forEach(function (m) {
            const tr = document.createElement('tr');
            const valores = [
                m.data,
                m.tipo === 'entrada' ? 'Entrada' : 'Saida',
                m.descricao,
                m.forma,
                m.usuario,
                (m.tipo === 'entrada' ? '+ ' : '- ') + m.valor
            ];
            valores.forEach(function (valor, index) {
                const td = document.createElement('td');
                td.textContent = valor;
                if (index === 5) {
                    td.className = 'text-end fw-semibold ' + (m.tipo === 'entrada' ? 'text-success' : 'text-danger');
                }
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
    });
});
</script>
