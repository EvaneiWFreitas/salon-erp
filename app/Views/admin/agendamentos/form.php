<?php
$editando = $agendamento !== null;
$action = $editando ? url('admin/agendamentos/' . $agendamento['id']) : url('admin/agendamentos');
$clienteInicial = $clienteAtual ?? null;
$dataInicial = old('data', $editando ? $agendamento['data'] : ($prefill['data'] ?? date('Y-m-d')));
$horaInicial = old('hora_inicio', $editando ? hora_br($agendamento['hora_inicio']) : ($prefill['hora'] ?? ''));
$statusAtual = old('status', $editando ? $agendamento['status'] : 'confirmado');
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1><?= $editando ? 'Editar agendamento' : 'Novo agendamento' ?></h1>
        <div class="page-sub">Preencha os dados e confirme a disponibilidade do horario.</div>
    </div>
    <a href="<?= url('admin/agendamentos') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= $action ?>" id="formAgendamento">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-person me-2"></i>Cliente</div>
                <div class="card-body">
                    <label class="form-label" for="clienteBusca">Buscar cliente *</label>
                    <div class="position-relative">
                        <input type="text" class="form-control" id="clienteBusca" autocomplete="off" placeholder="Digite nome, telefone ou CPF..."
                               value="<?= e($clienteInicial['nome'] ?? '') ?>" required>
                        <input type="hidden" name="cliente_id" id="clienteId" value="<?= e($clienteInicial['id'] ?? old('cliente_id', '')) ?>">
                        <div id="clienteResultados" class="position-absolute w-100 bg-white border rounded-3 shadow d-none" style="z-index:1050;max-height:260px;overflow-y:auto"></div>
                    </div>
                    <div class="form-text">Selecionar um cliente e obrigatorio. Cadastre novos clientes no modulo de clientes.</div>
                    <?php if ($editando): ?>
                        <div class="mt-2 text-muted-2" style="font-size:.82rem">Cliente atual: <strong><?= e($agendamento['cliente_nome']) ?></strong></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-soft">
                <div class="card-header"><i class="bi bi-calendar-event me-2"></i>Servico e horario</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="servico_id">Servico *</label>
                            <select class="form-select" id="servico_id" name="servico_id" required>
                                <option value="">Selecione</option>
                                <?php foreach ($servicos as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" data-duracao="<?= (int) $s['duracao_minutos'] ?>" <?= (int) old('servico_id', $agendamento['servico_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>>
                                        <?= e($s['nome']) ?> — <?= money($s['preco']) ?> (<?= (int) $s['duracao_minutos'] ?> min)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="profissional_id">Profissional *</label>
                            <select class="form-select" id="profissional_id" name="profissional_id" required>
                                <option value="">Selecione</option>
                                <?php foreach ($profissionais as $p): ?>
                                    <option value="<?= (int) $p['id'] ?>" <?= (int) old('profissional_id', $agendamento['profissional_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="data">Data *</label>
                            <input type="date" class="form-control" id="data" name="data" value="<?= e($dataInicial) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="hora_inicio">Hora *</label>
                            <input type="time" class="form-control" id="hora_inicio" name="hora_inicio" value="<?= e($horaInicial) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="status">Status *</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="confirmado" <?= $statusAtual === 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                                <option value="pendente" <?= $statusAtual === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                                <?php if ($editando): ?>
                                    <option value="concluido" <?= $statusAtual === 'concluido' ? 'selected' : '' ?> disabled>Concluido (use a conclusao)</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="observacoes">Observacoes</label>
                            <textarea class="form-control" id="observacoes" name="observacoes" rows="3"><?= e(old('observacoes', $agendamento['observacoes'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Resumo</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Valor do servico</span><strong id="resumoServico">—</strong></div>
                    <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Duracao</span><strong id="resumoDuracao">—</strong></div>
                    <div class="d-flex justify-content-between py-2"><span class="text-muted-2">Termino previsto</span><strong id="resumoFim">—</strong></div>
                </div>
            </div>
            <div class="card-soft">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i> <?= $editando ? 'Salvar alteracoes' : 'Criar agendamento' ?></button>
                    <div class="form-text text-center mt-2">Conflitos de horario sao verificados automaticamente.</div>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const busca = document.getElementById('clienteBusca');
    const hidden = document.getElementById('clienteId');
    const resultados = document.getElementById('clienteResultados');
    const servico = document.getElementById('servico_id');
    const hora = document.getElementById('hora_inicio');
    let timer = null;

    function limpar() {
        resultados.classList.add('d-none');
        resultados.innerHTML = '';
        hidden.value = '';
    }

    busca.addEventListener('input', function () {
        hidden.value = '';
        clearTimeout(timer);
        const termo = busca.value.trim();
        if (termo.length < 2) { limpar(); return; }
        timer = setTimeout(() => {
            fetch(<?= json_encode(url('admin/clientes/buscar')) ?> + '?q=' + encodeURIComponent(termo), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => r.json())
                .then((data) => {
                    resultados.innerHTML = '';
                    if (!data.clientes || !data.clientes.length) {
                        resultados.innerHTML = '<div class="p-3 text-muted-2" style="font-size:.85rem">Nenhum cliente encontrado.</div>';
                        resultados.classList.remove('d-none');
                        return;
                    }
                    data.clientes.forEach((c) => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'dropdown-item p-2 border-bottom text-start w-100';
                        item.innerHTML = '<strong>' + c.nome + '</strong><br><small class="text-muted-2">' + c.codigo + ' · ' + (c.whatsapp || c.telefone || '') + '</small>';
                        item.addEventListener('click', () => {
                            busca.value = c.nome;
                            hidden.value = c.id;
                            limpar();
                        });
                        resultados.appendChild(item);
                    });
                    resultados.classList.remove('d-none');
                });
        }, 280);
    });

    document.addEventListener('click', (e) => {
        if (!resultados.contains(e.target) && e.target !== busca) resultados.classList.add('d-none');
    });

    function atualizarResumo() {
        const opt = servico.options[servico.selectedIndex];
        const duracao = opt ? Number(opt.dataset.duracao || 0) : 0;
        const texto = opt && opt.value ? opt.textContent.trim() : '—';
        document.getElementById('resumoServico').textContent = texto;
        document.getElementById('resumoDuracao').textContent = duracao ? duracao + ' min' : '—';
        if (duracao && hora.value) {
            const [h, m] = hora.value.split(':').map(Number);
            const fim = new Date(2000, 0, 1, h, m + duracao);
            document.getElementById('resumoFim').textContent = String(fim.getHours()).padStart(2, '0') + ':' + String(fim.getMinutes()).padStart(2, '0');
        } else {
            document.getElementById('resumoFim').textContent = '—';
        }
    }
    servico.addEventListener('change', atualizarResumo);
    hora.addEventListener('change', atualizarResumo);
    atualizarResumo();
});
</script>
