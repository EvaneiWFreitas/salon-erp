<?php
$f = $filtros ?? ['profissional_id' => '', 'status' => ''];
$statusMap = agendamento_status_map();
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Agenda</h1>
        <div class="page-sub">Visualize, reagende e gerencie todos os atendimentos.</div>
    </div>
    <?php if (can('agendamentos.gerenciar')): ?>
        <a href="<?= url('admin/agendamentos/novo') ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Novo agendamento</a>
    <?php endif; ?>
</div>

<form class="filters-bar" id="filtrosAgenda">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Profissional</label>
            <select class="form-select" name="profissional_id" id="filtroProfissional">
                <option value="">Todos</option>
                <?php foreach ($profissionais as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= $f['profissional_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['nome']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Status</label>
            <select class="form-select" name="status" id="filtroStatus">
                <option value="">Todos</option>
                <?php foreach ($statusMap as $chave => $item): ?>
                    <option value="<?= e($chave) ?>" <?= $f['status'] === $chave ? 'selected' : '' ?>><?= e($item['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <a href="<?= url('admin/agendamentos') ?>" class="btn btn-outline-primary w-100">Limpar filtros</a>
        </div>
    </div>
</form>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card-soft">
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card-soft">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Hoje &middot; <?= date('d/m/Y') ?></span>
                <span class="badge badge-soft-primary"><?= count($hoje) ?> agendamentos</span>
            </div>
            <div class="card-body py-2" style="max-height:720px;overflow-y:auto">
                <?php foreach ($hoje as $a): ?>
                    <div class="d-flex gap-2 py-2 border-bottom align-items-center">
                        <a href="<?= url('admin/agendamentos/' . $a['id']) ?>" class="d-flex gap-2 flex-grow-1 text-decoration-none text-reset">
                            <div class="text-center" style="min-width:52px">
                                <div class="fw-bold text-primary"><?= hora_br($a['hora_inicio']) ?></div>
                                <div class="text-muted-2" style="font-size:.68rem"><?= hora_br($a['hora_fim']) ?></div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold" style="font-size:.88rem"><?= e($a['cliente_nome']) ?></div>
                                <div class="text-muted-2" style="font-size:.76rem"><?= e($a['servico_nome']) ?> &middot; <?= e($a['profissional_nome']) ?></div>
                            </div>
                            <div class="align-self-center"><?= status_badge($a['status']) ?></div>
                        </a>
                        <?php if (can('agendamentos.gerenciar')): ?>
                            <?php
                            $avisoExclusao = 'Excluir o agendamento de ' . $a['cliente_nome'] . ' (' . hora_br($a['hora_inicio']) . ')?';
                            if ($a['status'] === 'concluido') {
                                $avisoExclusao .= ' O atendimento e os registros financeiros vinculados continuarao no sistema.';
                            }
                            ?>
                            <form method="post" action="<?= url('admin/agendamentos/' . $a['id'] . '/excluir') ?>" data-confirm="<?= e($avisoExclusao) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="Excluir agendamento"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$hoje): ?>
                    <div class="text-muted-2 py-4 text-center">Nenhum agendamento para hoje.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('calendar');
    if (!el || typeof FullCalendar === 'undefined') return;

    const filtroProf = document.getElementById('filtroProfissional');
    const filtroStatus = document.getElementById('filtroStatus');
    const baseEventos = <?= json_encode(url('admin/agendamentos/eventos')) ?>;
    const moveUrl = <?= json_encode(url('admin/agendamentos')) ?>;

    const calendar = new FullCalendar.Calendar(el, {
        initialView: 'dayGridMonth',
        height: 720,
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
        buttonText: { today: 'Hoje', month: 'Mes', week: 'Semana', list: 'Lista' },
        titleFormat: { year: 'numeric', month: 'long' },
        dayMaxEvents: 3,
        events: function (info, success, failure) {
            const params = new URLSearchParams({ start: info.startStr, end: info.endStr });
            if (filtroProf.value) params.set('profissional_id', filtroProf.value);
            if (filtroStatus.value) params.set('status', filtroStatus.value);
            fetch(baseEventos + '?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => r.json()).then(success).catch(failure);
        },
        eventClick: function (info) {
            info.jsEvent.preventDefault();
            if (info.event.url) window.location.href = info.event.url;
        },
        editable: <?= can('agendamentos.gerenciar') ? 'true' : 'false' ?>,
        eventDrop: function (info) {
            const data = new URLSearchParams({
                data: info.event.startStr.slice(0, 10),
                hora_inicio: info.event.startStr.slice(11, 16),
                _token: Salon.csrfToken
            });
            Salon.request(moveUrl + '/' + info.event.id + '/mover', { method: 'POST', body: data }).then((res) => {
                if (res.data && res.data.ok) {
                    Salon.toast('success', 'Agendamento reagendado.');
                } else {
                    info.revert();
                    Salon.alert('Nao foi possivel mover', (res.data && res.data.message) || 'Tente novamente.', 'error');
                }
            });
        }
    });
    calendar.render();

    [filtroProf, filtroStatus].forEach((sel) => sel.addEventListener('change', () => calendar.refetchEvents()));
});
</script>
