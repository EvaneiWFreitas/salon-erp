<?php ?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Horarios de funcionamento</h1>
        <div class="page-sub">Dias e horarios em que o salao atende. O agendamento online respeita estas configuracoes.</div>
    </div>
    <a href="<?= url('admin/configuracoes') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
</div>

<form method="post" action="<?= url('admin/configuracoes/horarios') ?>">
    <?= csrf_field() ?>
    <div class="card-soft">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Dia</th>
                            <th style="width:160px">Abre</th>
                            <th style="width:160px">Fecha</th>
                            <th class="text-center" style="width:120px">Aberto</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($horarios as $h): ?>
                        <?php $dia = (int) $h['dia_semana']; ?>
                        <tr>
                            <td class="fw-semibold"><?= e(dia_semana_nome($dia)) ?></td>
                            <td><input type="time" class="form-control" name="abre[<?= $dia ?>]" value="<?= e(substr((string) $h['abre'], 0, 5)) ?>" <?= can('configuracoes.gerenciar') ? '' : 'disabled' ?>></td>
                            <td><input type="time" class="form-control" name="fecha[<?= $dia ?>]" value="<?= e(substr((string) $h['fecha'], 0, 5)) ?>" <?= can('configuracoes.gerenciar') ? '' : 'disabled' ?>></td>
                            <td class="text-center">
                                <div class="form-check form-switch d-inline-block">
                                    <input class="form-check-input" type="checkbox" name="ativo[<?= $dia ?>]" value="1" <?= (int) $h['ativo'] === 1 ? 'checked' : '' ?> <?= can('configuracoes.gerenciar') ? '' : 'disabled' ?>>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="text-muted-2 mt-3" style="font-size:.82rem">
                <i class="bi bi-info-circle me-1"></i> Dias desmarcados nao aparecem para agendamento online. O horario de abertura deve ser anterior ao de fechamento.
            </div>
        </div>
    </div>

    <?php if (can('configuracoes.gerenciar')): ?>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Salvar horarios</button>
            <a href="<?= url('admin/configuracoes/horarios') ?>" class="btn btn-outline-primary">Descartar</a>
        </div>
    <?php endif; ?>
</form>
