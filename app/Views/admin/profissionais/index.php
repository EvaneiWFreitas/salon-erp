<?php
$val = static fn (string $campo, string $padrao = ''): string => e(old($campo, $profissional[$campo] ?? $padrao));
?>
<div class="page-head d-flex flex-wrap justify-content-between align-items-end gap-2">
    <div>
        <h1>Profissionais</h1>
        <div class="page-sub">Equipe, comissoes e disponibilidade de agenda.</div>
    </div>
    <?php if (can('profissionais.gerenciar')): ?>
        <a href="<?= url('admin/profissionais/novo') ?>" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Novo profissional</a>
    <?php endif; ?>
</div>

<div class="card-soft">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-table>
            <thead>
                <tr>
                    <th>Profissional</th>
                    <th>Contato</th>
                    <th>Especialidades</th>
                    <th class="text-center">Comissao</th>
                    <th class="text-center">Atendimentos</th>
                    <th class="text-end">Comissoes pend.</th>
                    <th>Situacao</th>
                    <th class="text-end">Acoes</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($profissionais as $p): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if (!empty($p['foto'])): ?>
                                <img src="<?= e(upload_url($p['foto'])) ?>" alt="<?= e($p['nome']) ?>" class="avatar-sm" style="border-radius:12px">
                            <?php else: ?>
                                <span class="avatar-initials"><?= e(mb_strtoupper(mb_substr($p['nome'], 0, 1))) ?></span>
                            <?php endif; ?>
                            <span class="fw-semibold"><?= e($p['nome']) ?></span>
                        </div>
                    </td>
                    <td>
                        <div style="font-size:.85rem"><?= e($p['telefone'] ?: '—') ?></div>
                        <div class="text-muted-2" style="font-size:.75rem"><?= e($p['email'] ?: '') ?></div>
                    </td>
                    <td class="text-muted-2" style="font-size:.83rem"><?= e($p['especialidades'] ?: '—') ?></td>
                    <td class="text-center"><?= number_br($p['comissao_percentual'], 0) ?>%</td>
                    <td class="text-center"><?= (int) $p['total_atendimentos'] ?></td>
                    <td class="text-end <?= (float) $p['comissoes_pendentes'] > 0 ? 'text-danger fw-semibold' : 'text-muted-2' ?>"><?= money($p['comissoes_pendentes']) ?></td>
                    <td><?= (int) $p['ativo'] === 1 ? '<span class="badge badge-soft-success">Ativo</span>' : '<span class="badge badge-soft-secondary">Inativo</span>' ?></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="<?= url('admin/profissionais/' . $p['id'] . '/agenda') ?>" class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="tooltip" title="Agenda e disponibilidade"><i class="bi bi-calendar-week"></i></a>
                            <?php if (can('profissionais.gerenciar')): ?>
                                <a href="<?= url('admin/profissionais/' . $p['id'] . '/editar') ?>" class="btn btn-sm btn-outline-primary btn-icon" data-bs-toggle="tooltip" title="Editar"><i class="bi bi-pencil"></i></a>
                                <?php if ((int) $p['ativo'] === 1): ?>
                                    <form method="post" action="<?= url('admin/profissionais/' . $p['id'] . '/excluir') ?>" class="d-inline" data-confirm="Desativar este profissional?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Desativar"><i class="bi bi-person-dash"></i></button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$profissionais): ?>
        <div class="empty-state"><i class="bi bi-people"></i>Nenhum profissional cadastrado.</div>
    <?php endif; ?>
</div>
