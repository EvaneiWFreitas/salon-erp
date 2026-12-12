<?php
$hoje = date('Y-m-d');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/compras') ?>">Compras</a> / Nova</div>
        <h1>Nova compra</h1>
        <div class="page-sub">Registre a entrada de mercadoria e atualize o custo do estoque.</div>
    </div>
    <a href="<?= url('admin/compras') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= url('admin/compras') ?>" id="formCompra">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-box-arrow-in-down me-2"></i>Itens da compra</div>
                <div class="card-body">
                    <div class="row g-2 align-items-end mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Produto</label>
                            <select class="form-select" id="produtoPicker">
                                <option value="">Selecione um produto</option>
                                <?php foreach ($produtos as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>"
                                            data-nome="<?= e($p['nome']) ?>"
                                            data-custo="<?= e((string) $p['custo']) ?>"
                                            data-estoque="<?= (int) $p['estoque'] ?>">
                                        <?= e($p['nome']) ?> — custo <?= money($p['custo']) ?> (<?= (int) $p['estoque'] ?> em estoque)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Qtd</label>
                            <input type="number" class="form-control" id="qtdPicker" value="1" min="1">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Custo un.</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="custoPicker" placeholder="0,00">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-outline-primary w-100" id="addItem"><i class="bi bi-plus-lg me-1"></i> Add</button>
                        </div>
                    </div>

                    <div id="itensCompra" class="d-grid gap-2"></div>
                    <div id="semItens" class="empty-state py-4">
                        <i class="bi bi-box"></i>
                        <p class="mb-0">Nenhum item adicionado ainda.</p>
                    </div>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-journal-text me-2"></i>Observacoes</div>
                <div class="card-body">
                    <textarea class="form-control" id="observacoes" name="observacoes" rows="2" placeholder="Nota fiscal, condicoes de pagamento, prazo de entrega..."></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-truck me-2"></i>Dados da compra</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="fornecedor_id">Fornecedor</label>
                        <select class="form-select" id="fornecedor_id" name="fornecedor_id" required>
                            <option value="">Selecione</option>
                            <?php foreach ($fornecedores as $f): ?>
                                <option value="<?= (int) $f['id'] ?>"><?= e($f['nome_fantasia'] ?: $f['razao_social']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="data">Data da compra</label>
                        <input type="date" class="form-control" id="data" name="data" value="<?= e($hoje) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="status">Situacao</label>
                        <select class="form-select" id="status" name="status">
                            <option value="recebida">Recebida (entra no estoque agora)</option>
                            <option value="pendente">Pendente (aguardando entrega)</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-between py-3 border-top">
                        <span class="fw-semibold">Total</span>
                        <strong class="fs-5 text-primary" data-total>R$ 0,00</strong>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2-circle me-1"></i> Registrar compra</button>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body small text-muted-2">
                    <i class="bi bi-info-circle me-1"></i> Compras recebidas atualizam estoque e custo automaticamente, gerando movimentacao de entrada. Compras pendentes podem ser recebidas depois.
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formCompra');
    const picker = document.getElementById('produtoPicker');
    const qtdPicker = document.getElementById('qtdPicker');
    const custoPicker = document.getElementById('custoPicker');
    const lista = document.getElementById('itensCompra');
    const semItens = document.getElementById('semItens');
    const totalEl = form.querySelector('[data-total]');

    function recalcular() {
        let total = 0;
        lista.querySelectorAll('[data-item-row]').forEach(function (row) {
            const qtd = Math.max(0, parseInt(row.querySelector('input[name="quantidade[]"]').value, 10) || 0);
            const custo = Math.max(0, parseFloat(row.querySelector('input[name="custo_unitario[]"]').value.replace(',', '.')) || 0);
            const linha = qtd * custo;
            row.querySelector('[data-line-total]').textContent = Salon.money(linha);
            total += linha;
        });
        totalEl.textContent = Salon.money(total);
    }

    function adicionar() {
        const opt = picker.options[picker.selectedIndex];
        if (!picker.value || !opt) return;
        const custo = parseFloat((custoPicker.value || opt.dataset.custo || '0').replace(',', '.')) || 0;
        const qtd = Math.max(1, parseInt(qtdPicker.value, 10) || 1);
        const nome = opt.dataset.nome || opt.textContent;

        const row = document.createElement('div');
        row.className = 'd-flex align-items-center gap-2 border rounded-3 p-2';
        row.dataset.itemRow = '';
        row.innerHTML =
            '<input type="hidden" name="produto_id[]" value="' + picker.value + '">' +
            '<div class="flex-grow-1"><div class="fw-semibold">' + nome + '</div>' +
            '<div class="text-muted-2" style="font-size:.76rem">' + (opt.dataset.estoque || 0) + ' em estoque</div></div>' +
            '<input type="number" class="form-control" name="quantidade[]" min="1" value="' + qtd + '" style="max-width:90px">' +
            '<input type="number" step="0.01" min="0" class="form-control" name="custo_unitario[]" value="' + custo.toFixed(2) + '" style="max-width:120px">' +
            '<div class="fw-semibold" style="min-width:90px;text-align:right" data-line-total>R$ 0,00</div>' +
            '<button type="button" class="btn btn-outline-danger btn-icon" data-remove-item><i class="bi bi-x-lg"></i></button>';

        row.querySelector('[data-remove-item]').addEventListener('click', function () {
            row.remove();
            semItens.style.display = lista.children.length ? 'none' : 'block';
            recalcular();
        });

        row.querySelectorAll('input').forEach(function (input) {
            input.addEventListener('input', recalcular);
        });

        lista.appendChild(row);
        semItens.style.display = 'none';
        picker.value = '';
        qtdPicker.value = '1';
        custoPicker.value = '';
        recalcular();
    }

    document.getElementById('addItem').addEventListener('click', adicionar);
    picker.addEventListener('change', function () {
        const opt = picker.options[picker.selectedIndex];
        custoPicker.value = picker.value && opt ? opt.dataset.custo : '';
        if (picker.value) qtdPicker.focus();
    });
    qtdPicker.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); adicionar(); } });

    form.addEventListener('submit', function (e) {
        if (!lista.children.length) {
            e.preventDefault();
            Salon.toast('warning', 'Adicione pelo menos um produto a compra.');
        }
    });
});
</script>
