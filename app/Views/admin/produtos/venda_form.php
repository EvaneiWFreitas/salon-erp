<?php
$formas = ['dinheiro' => 'Dinheiro', 'pix' => 'PIX', 'credito' => 'Cartao de credito', 'debito' => 'Cartao de debito', 'transferencia' => 'Transferencia', 'outro' => 'Outro'];
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/produtos/vendas') ?>">Vendas</a> / Nova</div>
        <h1>Nova venda</h1>
        <div class="page-sub">Registre a venda de produtos e baixe o estoque automaticamente.</div>
    </div>
    <a href="<?= url('admin/produtos/vendas') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= url('admin/produtos/vendas') ?>" data-venda-form id="formVenda">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-cart-plus me-2"></i>Itens da venda</div>
                <div class="card-body">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-7">
                            <label class="form-label">Produto</label>
                            <select class="form-select" id="produtoPicker">
                                <option value="">Selecione um produto</option>
                                <?php foreach ($produtos as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" data-nome="<?= e($p['nome']) ?>" data-preco="<?= e((string) $p['preco']) ?>" data-estoque="<?= (int) $p['estoque'] ?>" <?= (int) $p['estoque'] <= 0 ? 'disabled' : '' ?>>
                                        <?= e($p['nome']) ?> — <?= money($p['preco']) ?> (<?= (int) $p['estoque'] ?> disp.)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Qtd</label>
                            <input type="number" class="form-control" id="qtdPicker" value="1" min="1">
                        </div>
                        <div class="col-md-3">
                            <button type="button" class="btn btn-outline-primary w-100" id="addItem"><i class="bi bi-plus-lg me-1"></i> Adicionar</button>
                        </div>
                    </div>

                    <div id="itensVenda" class="d-grid gap-2"></div>
                    <div id="semItens" class="empty-state py-4">
                        <i class="bi bi-cart"></i>
                        <p class="mb-0">Nenhum item adicionado ainda.</p>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-person me-2"></i>Cliente e observacoes</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="cliente_id">Cliente</label>
                            <select class="form-select" id="cliente_id" name="cliente_id">
                                <option value="0">Consumidor final</option>
                                <?php foreach ($clientes as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"><?= e($c['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profissional_id">Profissional (comissao)</label>
                            <select class="form-select" id="profissional_id" name="profissional_id">
                                <option value="0">Nenhum</option>
                                <?php foreach ($profissionais as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"><?= e($p['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observacoes">Observacoes</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-receipt me-2"></i>Fechamento</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Subtotal</span><strong data-subtotal>R$ 0,00</strong></div>
                    <div class="py-2 border-bottom">
                        <label class="form-label" for="cupom">Cupom de desconto</label>
                        <input type="text" class="form-control text-uppercase" id="cupom" name="cupom" placeholder="Ex.: BELEZA10" maxlength="40" autocomplete="off">
                        <div class="form-text">Se informado, substitui o desconto manual.</div>
                    </div>
                    <div class="py-2 border-bottom">
                        <label class="form-label" for="desconto">Desconto (R$)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="desconto" name="desconto" value="0.00">
                    </div>
                    <div class="d-flex justify-content-between py-3">
                        <span class="fw-semibold">Total</span>
                        <strong class="fs-5 text-primary" data-total>R$ 0,00</strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="forma_pagamento">Forma de pagamento</label>
                        <select class="form-select" id="forma_pagamento" name="forma_pagamento">
                            <?php foreach ($formas as $chave => $label): ?>
                                <option value="<?= e($chave) ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="status">Situacao</label>
                        <select class="form-select" id="status" name="status">
                            <option value="paga">Paga</option>
                            <option value="pendente">Pendente (gera conta a receber)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" id="btnFinalizar"><i class="bi bi-check2-circle me-1"></i> Finalizar venda</button>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body small text-muted-2">
                    <i class="bi bi-info-circle me-1"></i> Vendas pagas entram no caixa aberto. Vendas pendentes geram conta a receber no nome do cliente.
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formVenda');
    const picker = document.getElementById('produtoPicker');
    const qtdPicker = document.getElementById('qtdPicker');
    const lista = document.getElementById('itensVenda');
    const semItens = document.getElementById('semItens');
    let seq = 0;

    function refreshState() {
        semItens.style.display = lista.children.length ? 'none' : 'block';
        form.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function adicionar() {
        const opt = picker.options[picker.selectedIndex];
        if (!picker.value || !opt) return;
        const preco = parseFloat(opt.dataset.preco || '0');
        const nome = opt.dataset.nome || '';
        const qtd = Math.max(1, parseInt(qtdPicker.value, 10) || 1);

        const row = document.createElement('div');
        row.className = 'd-flex align-items-center gap-2 border rounded-3 p-2';
        row.dataset.itemRow = '';
        row.dataset.preco = String(preco);
        row.innerHTML =
            '<input type="hidden" name="produto_id[]" value="' + picker.value + '">' +
            '<div class="flex-grow-1"><div class="fw-semibold">' + nome + '</div>' +
            '<div class="text-muted-2" style="font-size:.76rem">' + Salon.money(preco) + ' / un</div></div>' +
            '<input type="number" class="form-control" name="quantidade[]" min="1" value="' + qtd + '" style="max-width:90px">' +
            '<div class="fw-semibold" style="min-width:90px;text-align:right" data-line-total>' + Salon.money(preco * qtd) + '</div>' +
            '<button type="button" class="btn btn-outline-danger btn-icon" data-remove-item><i class="bi bi-x-lg"></i></button>';

        row.querySelector('[data-remove-item]').addEventListener('click', () => {
            row.remove();
            refreshState();
        });

        lista.appendChild(row);
        picker.value = '';
        qtdPicker.value = '1';
        refreshState();
    }

    document.getElementById('addItem').addEventListener('click', adicionar);
    picker.addEventListener('change', () => { if (picker.value) qtdPicker.focus(); });
    qtdPicker.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); adicionar(); } });
});
</script>
