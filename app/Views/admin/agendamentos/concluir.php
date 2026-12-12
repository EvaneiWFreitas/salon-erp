<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/agendamentos/' . $agendamento['id']) ?>">Agendamento</a> / Concluir</div>
        <h1>Concluir atendimento</h1>
        <div class="page-sub"><?= e($agendamento['cliente_nome']) ?> &middot; <?= e($agendamento['servico_nome']) ?> &middot; <?= date_br($agendamento['data']) ?> <?= hora_br($agendamento['hora_inicio']) ?></div>
    </div>
    <a href="<?= url('admin/agendamentos/' . $agendamento['id']) ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<?php if (!$caixaAberto): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>O caixa esta fechado. Voce pode concluir o atendimento e receber depois, ou abrir o caixa para registrar o pagamento imediatamente.</div>
<?php endif; ?>

<form method="post" action="<?= url('admin/agendamentos/' . $agendamento['id'] . '/concluir') ?>" data-venda-form>
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-cash-coin me-2"></i>Valores</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="valor_servicos">Valor dos servicos (R$) *</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="valor_servicos" name="valor_servicos" value="<?= e(number_format((float) $agendamento['valor'], 2, '.', '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="desconto">Desconto (R$)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="desconto" name="desconto" value="0.00">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="forma_pagamento">Forma de pagamento</label>
                            <select class="form-select" id="forma_pagamento" name="forma_pagamento">
                                <?php foreach ($formas as $chave => $label): ?>
                                    <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Total a receber</label>
                            <div class="form-control bg-soft fw-bold" data-total style="min-height:46px"></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="receber_agora" name="receber_agora" value="1" checked>
                                <label class="form-check-label" for="receber_agora">Receber agora e lancar no caixa</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observacoes">Observacoes do atendimento</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-2"></i>Produtos utilizados</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addProduto"><i class="bi bi-plus-lg me-1"></i> Adicionar</button>
                </div>
                <div class="card-body">
                    <div id="produtosLista" class="d-grid gap-2"></div>
                    <div class="text-muted-2 mt-2" style="font-size:.8rem">O estoque sera reduzido automaticamente e o custo entra no atendimento.</div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card-soft mb-3">
                <div class="card-header">Resumo do agendamento</div>
                <div class="card-body">
                    <dl class="row detail-list mb-0">
                        <dt class="col-5">Cliente</dt><dd class="col-7"><?= e($agendamento['cliente_nome']) ?></dd>
                        <dt class="col-5">Servico</dt><dd class="col-7"><?= e($agendamento['servico_nome']) ?></dd>
                        <dt class="col-5">Profissional</dt><dd class="col-7"><?= e($agendamento['profissional_nome']) ?></dd>
                        <dt class="col-5">Data</dt><dd class="col-7"><?= date_br($agendamento['data']) ?> <?= hora_br($agendamento['hora_inicio']) ?></dd>
                        <dt class="col-5">Codigo</dt><dd class="col-7 mb-0"><?= e($agendamento['codigo']) ?></dd>
                    </dl>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body">
                    <button type="submit" class="btn btn-success w-100 btn-lg"><i class="bi bi-check2-circle me-1"></i> Concluir atendimento</button>
                    <div class="form-text text-center mt-2">Gera atendimento, conta a receber, comissao e pontos de fidelidade.</div>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="produtoTemplate">
    <div class="d-flex gap-2 align-items-center" data-item-row>
        <select class="form-select" name="produto_id[]">
            <option value="">Selecione o produto</option>
            <?php foreach ($produtos as $p): ?>
                <option value="<?= (int) $p['id'] ?>" data-preco="<?= e((string) $p['preco']) ?>"><?= e($p['nome']) ?> (<?= (int) $p['estoque'] ?> disp.)</option>
            <?php endforeach; ?>
        </select>
        <input type="number" class="form-control" name="produto_qtd[]" min="0" value="1" style="max-width:90px" placeholder="Qtd">
        <button type="button" class="btn btn-outline-danger btn-icon" data-remove-produto><i class="bi bi-x-lg"></i></button>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const lista = document.getElementById('produtosLista');
    const tpl = document.getElementById('produtoTemplate');
    const valor = document.getElementById('valor_servicos');
    const desconto = document.getElementById('desconto');
    const totalBox = document.querySelector('[data-total]');

    function atualizarTotal() {
        const v = parseFloat(valor.value) || 0;
        const d = parseFloat(desconto.value) || 0;
        totalBox.textContent = Salon.money(Math.max(0, v - d));
    }
    valor.addEventListener('input', atualizarTotal);
    desconto.addEventListener('input', atualizarTotal);
    atualizarTotal();

    document.getElementById('addProduto').addEventListener('click', function () {
        const node = tpl.content.firstElementChild.cloneNode(true);
        node.querySelector('[data-remove-produto]').addEventListener('click', () => node.remove());
        lista.appendChild(node);
    });
});
</script>
