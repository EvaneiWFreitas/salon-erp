<?php
$dias = [0 => 'Domingo', 1 => 'Segunda', 2 => 'Terca', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sabado'];
$tempos = static fn (?string $t): string => $t ? substr($t, 0, 5) : '';
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <div class="breadcrumb-mini mb-1"><a href="<?= url('admin/profissionais') ?>">Profissionais</a> / Agenda</div>
        <h1><?= e($profissional['nome']) ?></h1>
        <div class="page-sub">Disponibilidade semanal, intervalos e bloqueios de agenda.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('admin/profissionais') ?>" class="btn btn-outline-primary"><i class="bi bi-arrow-left me-1"></i> Voltar</a>
        <?php if (can('profissionais.gerenciar')): ?>
            <a href="<?= url('admin/profissionais/' . $profissional['id'] . '/editar') ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Editar dados</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-soft">
            <div class="card-header"><i class="bi bi-calendar-week me-2"></i>Disponibilidade semanal</div>
            <form method="post" action="<?= url('admin/profissionais/' . $profissional['id'] . '/disponibilidade') ?>">
                <?= csrf_field() ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Dia</th><th>Atende</th><th>Inicio</th><th>Fim</th><th>Intervalo</th></tr></thead>
                        <tbody>
                        <?php foreach ($dias as $dia => $nome): ?>
                            <?php
                            $disp = $disponibilidades[$dia] ?? null;
                            $salao = $horariosSalao[$dia] ?? null;
                            $ativoDia = $disp !== null;
                            $inicio = $disp ? $tempos($disp['hora_inicio']) : ($salao ? $tempos($salao['abre']) : '09:00');
                            $fim = $disp ? $tempos($disp['hora_fim']) : ($salao ? $tempos($salao['fecha']) : '19:00');
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($nome) ?></td>
                                <td>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="dias[<?= $dia ?>]" value="1" id="dia<?= $dia ?>" <?= $ativoDia ? 'checked' : '' ?>>
                                    </div>
                                </td>
                                <td><input type="time" class="form-control form-control-sm" name="hora_inicio[<?= $dia ?>]" value="<?= e($inicio) ?>"></td>
                                <td><input type="time" class="form-control form-control-sm" name="hora_fim[<?= $dia ?>]" value="<?= e($fim) ?>"></td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <input type="time" class="form-control form-control-sm" name="intervalo_inicio[<?= $dia ?>]" value="<?= e($tempos($disp['intervalo_inicio'] ?? null)) ?>" title="Inicio do intervalo">
                                        <input type="time" class="form-control form-control-sm" name="intervalo_fim[<?= $dia ?>]" value="<?= e($tempos($disp['intervalo_fim'] ?? null)) ?>" title="Fim do intervalo">
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-body border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted-2" style="font-size:.8rem">Deixe o intervalo em branco se nao houver pausa.</span>
                    <?php if (can('profissionais.gerenciar')): ?>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Salvar disponibilidade</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <?php if (can('profissionais.gerenciar')): ?>
            <div class="card-soft mb-3">
                <div class="card-header"><i class="bi bi-calendar-x me-2"></i>Novo bloqueio</div>
                <div class="card-body">
                    <form method="post" action="<?= url('admin/profissionais/' . $profissional['id'] . '/bloqueios') ?>">
                        <?= csrf_field() ?>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label">Inicio</label>
                                <input type="datetime-local" class="form-control" name="data_inicio" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Fim</label>
                                <input type="datetime-local" class="form-control" name="data_fim" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Tipo</label>
                                <select class="form-select" name="tipo">
                                    <option value="folga">Folga</option>
                                    <option value="ferias">Ferias</option>
                                    <option value="feriado">Feriado</option>
                                    <option value="outro">Outro</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Motivo</label>
                                <input type="text" class="form-control" name="motivo" maxlength="255">
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Adicionar bloqueio</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card-soft">
            <div class="card-header">Bloqueios cadastrados</div>
            <div class="card-body py-2">
                <?php foreach ($bloqueios as $b): ?>
                    <div class="d-flex justify-content-between align-items-start py-2 border-bottom gap-2">
                        <div>
                            <div class="fw-semibold" style="font-size:.86rem"><?= e(datetime_br($b['data_inicio'])) ?> ate <?= e(datetime_br($b['data_fim'])) ?></div>
                            <div class="text-muted-2" style="font-size:.75rem">
                                <span class="badge badge-soft-primary me-1"><?= e(ucfirst($b['tipo'])) ?></span>
                                <?= e($b['motivo'] ?: 'Sem motivo informado') ?>
                            </div>
                        </div>
                        <?php if (can('profissionais.gerenciar')): ?>
                            <form method="post" action="<?= url('admin/bloqueios/' . $b['id'] . '/excluir') ?>" data-confirm="Remover este bloqueio?">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon"><i class="bi bi-trash"></i></button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$bloqueios): ?>
                    <div class="text-muted-2 py-3 text-center">Nenhum bloqueio cadastrado.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
